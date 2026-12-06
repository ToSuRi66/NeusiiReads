<?php
/**
 * Servei/Model de còpies de seguretat i restauració (`BackupService`).
 *
 * Capes de protecció contra pèrdua de dades:
 * 1. Utilitza `VACUUM INTO` de SQLite per generar instantànies 100% consistents en calent
 *    (resol el risc del mode WAL quan es copia la base de dades mentre l'app està en marxa).
 * 2. Còpia automàtica diària (`diari_YYYY-MM-DD.db`) i abans de cada migració (`premigracio_...`).
 * 3. Exportació completa en un sol fitxer `.zip` que conté:
 *    - `books.db` (còpia SQLite íntegra i compactada)
 *    - `uploads/` (totes les portades pujades manualment)
 *    - `diari_lectura.json` (exportació llegible en text pla/JSON per a tota la vida)
 * 4. Restauració segura des d'un `.zip` o `.db` amb comprovació d'integritat prèvia
 *    (`PRAGMA integrity_check`) i còpia d'emergència automàtica abans de sobreescriure.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use finfo;
use PDO;
use RuntimeException;
use ZipArchive;

final class BackupService
{
    private const MAX_AUTO_BACKUPS = 15;
    private const MAX_COVER_BYTES = 8 * 1024 * 1024; // 8 MB
    private const ZIP_REMINDER_DAYS = 30;
    private const LAST_ZIP_MARKER = '.last_zip_export';
    private const ALLOWED_COVER_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    /**
     * Crea una còpia de seguretat consistent de SQLite dins `data/backups/` mitjançant `VACUUM INTO`.
     *
     * @param string $prefix Prefix descriptiu: 'diari', 'premigracio', 'manual', 'abans_restaurar'
     * @return string Nom del fitxer creat (sense ruta)
     */
    public function createSnapshot(string $prefix = 'manual', ?string $customFilename = null): string
    {
        $backupsDir = Database::getBackupsDir();
        if (!is_dir($backupsDir) && !mkdir($backupsDir, 0775, true)) {
            throw new RuntimeException('No s’ha pogut crear la carpeta de còpies de seguretat.');
        }

        $safePrefix = preg_replace('/[^a-z0-9_-]/i', '_', $prefix) ?: 'manual';
        $filename = $customFilename ?? ($safePrefix . '_' . date('Ymd_His') . '.db');
        $targetPath = $backupsDir . DIRECTORY_SEPARATOR . $filename;

        if ($customFilename === null && is_file($targetPath)) {
            $filename = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.db';
            $targetPath = $backupsDir . DIRECTORY_SEPARATOR . $filename;
        } elseif (is_file($targetPath)) {
            @unlink($targetPath);
        }

        $pdo = Database::getConnection();
        $this->vacuumInto($pdo, $targetPath);

        if (in_array($safePrefix, ['diari', 'premigracio'], true)) {
            $this->pruneOldBackups($safePrefix, self::MAX_AUTO_BACKUPS);
        }

        return $filename;
    }

    /**
     * Garanteix que existeixi una còpia automàtica del dia d'avui si la base de dades ja té llibres.
     */
    public function ensureDailyBackup(): ?string
    {
        $todayFile = 'diari_' . date('Y-m-d') . '.db';
        $targetPath = Database::getBackupsDir() . DIRECTORY_SEPARATOR . $todayFile;

        if (is_file($targetPath)) {
            return null;
        }

        $pdo = Database::getConnection();
        try {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
        } catch (\Throwable) {
            return null;
        }

        if ($count === 0) {
            return null;
        }

        return $this->createSnapshot('diari', $todayFile);
    }

    /**
     * Retorna totes les còpies locals guardades a `data/backups/`, ordenades de més recent a més antiga.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listBackups(): array
    {
        $dir = Database::getBackupsDir();
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.db') ?: [];
        $items = [];

        foreach ($files as $path) {
            if (!is_file($path)) {
                continue;
            }
            $name = basename($path);
            $mtime = filemtime($path) ?: 0;
            $size = filesize($path) ?: 0;

            $items[] = [
                'filename'   => $name,
                'type_label' => $this->detectBackupTypeLabel($name),
                'size_bytes' => $size,
                'size_human' => $this->formatBytes($size),
                'timestamp'  => $mtime,
                'date_human' => date('d/m/Y H:i', $mtime),
            ];
        }

        usort($items, static fn(array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);
        return $items;
    }

    /**
     * Genera un fitxer `.zip` temporal amb la còpia completa (SQLite consistent + portades + JSON llegible).
     *
     * @return string Ruta absoluta del fitxer ZIP temporal generat
     */
    public function createFullZipExport(): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('L’extensió PHP ZipArchive no està disponible al servidor.');
        }

        $tmpDir = sys_get_temp_dir();
        $token = bin2hex(random_bytes(8));
        $tmpDbPath = $tmpDir . DIRECTORY_SEPARATOR . "neusiireads_snap_{$token}.db";
        $tmpZipPath = $tmpDir . DIRECTORY_SEPARATOR . "neusiireads_backup_{$token}.zip";

        $pdo = Database::getConnection();
        $this->vacuumInto($pdo, $tmpDbPath);

        $zip = new ZipArchive();
        if ($zip->open($tmpZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpDbPath);
            throw new RuntimeException('No s’ha pogut crear l’arxiu ZIP de còpia de seguretat.');
        }

        try {
            // 1. Base de dades SQLite íntegra i autocontinguda
            $zip->addFile($tmpDbPath, 'books.db');

            // 2. Exportació universal en JSON llegible (llibres + cites)
            $jsonExport = $this->buildReadableJsonExport($pdo);
            $zip->addFromString('diari_lectura.json', $jsonExport);

            // 3. Totes les portades pujades manualment
            $uploadsDir = Database::getUploadsDir();
            if (is_dir($uploadsDir)) {
                $files = scandir($uploadsDir) ?: [];
                foreach ($files as $file) {
                    if ($file === '.' || $file === '..') {
                        continue;
                    }
                    $fullPath = $uploadsDir . DIRECTORY_SEPARATOR . $file;
                    if (is_file($fullPath) && preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif)$/i', $file)) {
                        $zip->addFile($fullPath, 'uploads/' . $file);
                    }
                }
            }

            $zip->close();
        } finally {
            @unlink($tmpDbPath);
        }

        return $tmpZipPath;
    }

    /**
     * Restaura la base de dades (i les portades si és un `.zip`) des d'un fitxer pujat per l'usuari.
     *
     * @return array{books_restored: int, covers_restored: int, safety_backup: string}
     */
    public function restoreFromUploadedFile(string $tmpFilePath, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if ($ext === 'db' || $ext === 'sqlite') {
            $this->validateSqliteBackup($tmpFilePath);
            $safetyBackup = $this->replaceLiveDatabase($tmpFilePath);

            return [
                'books_restored'  => $this->countLiveBooks(),
                'covers_restored' => 0,
                'safety_backup'   => $safetyBackup,
            ];
        }

        if ($ext === 'zip') {
            if (!class_exists(ZipArchive::class)) {
                throw new RuntimeException('L’extensió PHP ZipArchive no està disponible.');
            }

            $zip = new ZipArchive();
            if ($zip->open($tmpFilePath) !== true) {
                throw new RuntimeException('El fitxer ZIP no és vàlid o està malmès.');
            }

            $extractDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'neusiireads_restore_' . bin2hex(random_bytes(8));
            mkdir($extractDir, 0775, true);

            try {
                $dbEntryIndex = $zip->locateName('books.db');
                if ($dbEntryIndex === false) {
                    throw new RuntimeException('Aquest fitxer ZIP no conté cap base de dades `books.db` de NeusiiReads.');
                }

                // Extraiem només `books.db` i les imatges segures de `uploads/` (mai executem ni extraiem fitxers estranys)
                $extractedDbPath = $extractDir . DIRECTORY_SEPARATOR . 'books.db';
                $dbStream = $zip->getStream('books.db');
                if ($dbStream === false) {
                    throw new RuntimeException('No s’ha pogut llegir `books.db` dins del ZIP.');
                }
                file_put_contents($extractedDbPath, $dbStream);
                fclose($dbStream);

                // Validem integritat abans de tocar res del sistema real
                $this->validateSqliteBackup($extractedDbPath);

                // Guardem còpia d'emergència i substituïm la base de dades
                $safetyBackup = $this->replaceLiveDatabase($extractedDbPath);

                // Restaurem les portades de `uploads/` verificant mida i tipus MIME real
                $uploadsDir = Database::getUploadsDir();
                if (!is_dir($uploadsDir)) {
                    mkdir($uploadsDir, 0775, true);
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $coversRestored = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = (string) $zip->getNameIndex($i);
                    if (!preg_match('#^uploads/([a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif))$#i', $entryName, $m)) {
                        continue;
                    }

                    $stat = $zip->statIndex($i);
                    if (is_array($stat) && isset($stat['size']) && (int) $stat['size'] > self::MAX_COVER_BYTES) {
                        continue;
                    }

                    $stream = $zip->getStream($entryName);
                    if ($stream === false) {
                        continue;
                    }

                    $tmpCover = $extractDir . DIRECTORY_SEPARATOR . 'cover_' . $i . '_' . $m[1];
                    $out = fopen($tmpCover, 'wb');
                    if ($out === false) {
                        fclose($stream);
                        continue;
                    }

                    $bytesCopied = 0;
                    $exceeded = false;
                    while (!feof($stream)) {
                        $chunk = fread($stream, 65536);
                        if ($chunk === false) {
                            break;
                        }
                        $bytesCopied += strlen($chunk);
                        if ($bytesCopied > self::MAX_COVER_BYTES) {
                            $exceeded = true;
                            break;
                        }
                        fwrite($out, $chunk);
                    }
                    fclose($out);
                    fclose($stream);

                    if ($exceeded || $bytesCopied === 0) {
                        @unlink($tmpCover);
                        continue;
                    }

                    $detectedMime = $finfo->file($tmpCover);
                    if (!is_string($detectedMime) || !in_array($detectedMime, self::ALLOWED_COVER_MIMES, true)) {
                        @unlink($tmpCover);
                        continue;
                    }

                    $destPath = $uploadsDir . DIRECTORY_SEPARATOR . $m[1];
                    if (@rename($tmpCover, $destPath) || copy($tmpCover, $destPath)) {
                        @unlink($tmpCover);
                        $coversRestored++;
                    } else {
                        @unlink($tmpCover);
                    }
                }

                return [
                    'books_restored'  => $this->countLiveBooks(),
                    'covers_restored' => $coversRestored,
                    'safety_backup'   => $safetyBackup,
                ];
            } finally {
                $zip->close();
                $this->removeDirectoryRecursive($extractDir);
            }
        }

        throw new RuntimeException('Format no suportat. Puja un fitxer `.zip` o `.db` exportat per NeusiiReads.');
    }

    /**
     * Restaura una de les còpies locals guardades a `data/backups/`.
     *
     * @return array{books_restored: int, safety_backup: string}
     */
    public function restoreFromLocalBackup(string $filename): array
    {
        if (!self::isSafeBackupFilename($filename)) {
            throw new RuntimeException('Nom de còpia de seguretat no vàlid.');
        }

        $sourcePath = Database::getBackupsDir() . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($sourcePath)) {
            throw new RuntimeException('No s’ha trobat la còpia de seguretat indicada.');
        }

        $this->validateSqliteBackup($sourcePath);
        $safetyBackup = $this->replaceLiveDatabase($sourcePath);

        return [
            'books_restored' => $this->countLiveBooks(),
            'safety_backup'  => $safetyBackup,
        ];
    }

    /**
     * Registra la data/hora actual com a darrera descàrrega de còpia externa `.zip`.
     */
    public function recordZipExport(): void
    {
        $backupsDir = Database::getBackupsDir();
        if (!is_dir($backupsDir)) {
            @mkdir($backupsDir, 0775, true);
        }
        $markerPath = $backupsDir . DIRECTORY_SEPARATOR . self::LAST_ZIP_MARKER;
        @file_put_contents($markerPath, (string) time(), LOCK_EX);
    }

    /**
     * Retorna l'estat de la darrera còpia externa `.zip` per al recordatori discret (>30 dies).
     *
     * @return array{
     *     last_export_timestamp: ?int,
     *     last_export_human: ?string,
     *     days_since: ?int,
     *     is_overdue: bool,
     *     never_exported: bool,
     *     threshold_days: int
     * }
     */
    public function getExternalBackupStatus(?int $activeBooksCount = null): array
    {
        $markerPath = Database::getBackupsDir() . DIRECTORY_SEPARATOR . self::LAST_ZIP_MARKER;
        $lastTs = null;

        if (is_file($markerPath)) {
            $raw = trim((string) @file_get_contents($markerPath));
            if ($raw !== '' && ctype_digit($raw)) {
                $val = (int) $raw;
                if ($val > 0) {
                    $lastTs = $val;
                }
            }
        }

        $count = $activeBooksCount ?? $this->countLiveBooks();
        $daysSince = $lastTs !== null ? max(0, (int) floor((time() - $lastTs) / 86400)) : null;
        $isOverdue = ($count > 0) && ($lastTs === null || $daysSince >= self::ZIP_REMINDER_DAYS);

        return [
            'last_export_timestamp' => $lastTs,
            'last_export_human'     => $lastTs !== null ? date('d/m/Y H:i', $lastTs) : null,
            'days_since'            => $daysSince,
            'is_overdue'            => $isOverdue,
            'never_exported'        => $lastTs === null,
            'threshold_days'        => self::ZIP_REMINDER_DAYS,
        ];
    }

    /**
     * Calcula l'espai en disc de la BD, portades i còpies locals, i detecta portades òrfenes.
     *
     * @return array<string, mixed>
     */
    public function getStorageDiagnostics(): array
    {
        $dbPath = Database::getDatabasePath();
        $dbBytes = 0;
        foreach ([$dbPath, $dbPath . '-wal', $dbPath . '-shm'] as $candidate) {
            if (is_file($candidate)) {
                $dbBytes += (int) (filesize($candidate) ?: 0);
            }
        }

        $uploadsDir = Database::getUploadsDir();
        $uploadsBytes = 0;
        $uploadsCount = 0;
        if (is_dir($uploadsDir)) {
            foreach (scandir($uploadsDir) ?: [] as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $full = $uploadsDir . DIRECTORY_SEPARATOR . $file;
                if (is_file($full) && preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif)$/i', $file)) {
                    $uploadsBytes += (int) (filesize($full) ?: 0);
                    $uploadsCount++;
                }
            }
        }

        $backupsDir = Database::getBackupsDir();
        $backupsBytes = 0;
        $backupsCount = 0;
        if (is_dir($backupsDir)) {
            foreach (glob($backupsDir . DIRECTORY_SEPARATOR . '*.db') ?: [] as $full) {
                if (is_file($full)) {
                    $backupsBytes += (int) (filesize($full) ?: 0);
                    $backupsCount++;
                }
            }
        }

        $orphans = $this->findOrphanCovers();
        $orphanBytes = 0;
        foreach ($orphans as $o) {
            $orphanBytes += $o['size'];
        }

        $totalBytes = $dbBytes + $uploadsBytes + $backupsBytes;

        return [
            'db_bytes'      => $dbBytes,
            'db_human'      => $this->formatBytes($dbBytes),
            'uploads_bytes' => $uploadsBytes,
            'uploads_human' => $this->formatBytes($uploadsBytes),
            'uploads_count' => $uploadsCount,
            'backups_bytes' => $backupsBytes,
            'backups_human' => $this->formatBytes($backupsBytes),
            'backups_count' => $backupsCount,
            'total_bytes'   => $totalBytes,
            'total_human'   => $this->formatBytes($totalBytes),
            'orphan_count'  => count($orphans),
            'orphan_bytes'  => $orphanBytes,
            'orphan_human'  => $this->formatBytes($orphanBytes),
        ];
    }

    /**
     * Elimina de forma segura les portades locals de `data/uploads/` que no referencia cap llibre (ni actiu ni a la paperera).
     *
     * @return array{deleted_count: int, freed_bytes: int, freed_human: string}
     */
    public function cleanupOrphanCovers(): array
    {
        $orphans = $this->findOrphanCovers();
        $deletedCount = 0;
        $freedBytes = 0;

        foreach ($orphans as $orphan) {
            if (is_file($orphan['path']) && @unlink($orphan['path'])) {
                $deletedCount++;
                $freedBytes += $orphan['size'];
            }
        }

        return [
            'deleted_count' => $deletedCount,
            'freed_bytes'   => $freedBytes,
            'freed_human'   => $this->formatBytes($freedBytes),
        ];
    }

    /**
     * Llista els fitxers d'imatge a `data/uploads/` que no consten a cap fila de `books` (incloses les de la paperera).
     *
     * @return array<int, array{filename: string, path: string, size: int}>
     */
    private function findOrphanCovers(): array
    {
        $uploadsDir = Database::getUploadsDir();
        if (!is_dir($uploadsDir)) {
            return [];
        }

        $pdo = Database::getConnection();
        $rows = $pdo
            ->query("SELECT DISTINCT cover_url FROM books WHERE cover_url IS NOT NULL AND cover_url != ''")
            ->fetchAll(PDO::FETCH_COLUMN);

        $referenced = [];
        foreach ($rows as $url) {
            $urlStr = (string) $url;
            if (preg_match('#^/(?:data/)?uploads/([a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp|gif))$#i', $urlStr, $m)) {
                $referenced[strtolower($m[1])] = true;
            }
        }

        $orphans = [];
        foreach (scandir($uploadsDir) ?: [] as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            if (!preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif)$/i', $file)) {
                continue;
            }
            if (isset($referenced[strtolower($file)])) {
                continue;
            }
            $fullPath = $uploadsDir . DIRECTORY_SEPARATOR . $file;
            if (is_file($fullPath)) {
                $orphans[] = [
                    'filename' => $file,
                    'path'     => $fullPath,
                    'size'     => (int) (filesize($fullPath) ?: 0),
                ];
            }
        }

        return $orphans;
    }

    /**
     * Comprova si un nom de fitxer de backup és segur (sense `../` ni caràcters rars).
     */
    public static function isSafeBackupFilename(string $filename): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_-]+\.db$/', $filename);
    }

    /**
     * Executa `VACUUM INTO` per crear una còpia SQLite compacta i consistent fins i tot en mode WAL.
     */
    private function vacuumInto(PDO $pdo, string $targetPath): void
    {
        // SQLite requereix una cadena literal entre cometes simples a VACUUM INTO
        $quoted = $pdo->quote($targetPath);
        $pdo->exec("VACUUM INTO {$quoted};");
    }

    /**
     * Verifica que un fitxer candidat sigui una base de dades SQLite íntegra amb la taula `books`.
     */
    private function validateSqliteBackup(string $filePath): void
    {
        try {
            $testPdo = new PDO('sqlite:' . $filePath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            $integrity = (string) $testPdo->query('PRAGMA integrity_check;')->fetchColumn();
            if (strtolower($integrity) !== 'ok') {
                throw new RuntimeException('El fitxer SQLite està corromput (' . $integrity . ').');
            }

            $tables = $testPdo
                ->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name IN ('books', 'quotes')")
                ->fetchAll(PDO::FETCH_COLUMN);

            if (!in_array('books', $tables, true)) {
                throw new RuntimeException('El fitxer no sembla una base de dades vàlida de NeusiiReads.');
            }
            $testPdo = null;
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new RuntimeException('No s’ha pogut llegir la base de dades: ' . $e->getMessage());
        }
    }

    /**
     * Guarda una còpia d'emergència de l'estat actual, substitueix `books.db` atòmicament i executa migracions pendents.
     */
    private function replaceLiveDatabase(string $newDbSourcePath): string
    {
        // 1. Còpia d'emergència de seguretat abans de tocar res
        $safetyBackup = $this->createSnapshot('abans_restaurar');

        $liveDbPath = Database::getDatabasePath();
        $stagedPath = $liveDbPath . '.restoring_' . bin2hex(random_bytes(4));

        if (!copy($newDbSourcePath, $stagedPath)) {
            throw new RuntimeException('No s’ha pogut preparar el fitxer de la base de dades per restaurar.');
        }

        // 2. Tanquem la connexió PDO activa, netegem els fitxers WAL/SHM antics i reanomenem atòmicament
        Database::resetConnection();
        @unlink($liveDbPath . '-wal');
        @unlink($liveDbPath . '-shm');
        @unlink($liveDbPath . '-journal');

        if (!rename($stagedPath, $liveDbPath)) {
            @unlink($stagedPath);
            throw new RuntimeException('No s’ha pogut substituir el fitxer de la base de dades.');
        }

        // 3. Reobrim i executem migracions per si la còpia era d'una versió anterior de l'app
        if (!function_exists('runMigrations')) {
            require_once dirname(__DIR__, 2) . '/config/migrate.php';
        }
        $pdo = Database::getConnection();
        \runMigrations($pdo);

        return $safetyBackup;
    }

    /**
     * Genera un JSON net i llegible amb tots els llibres i cites per a l'exportació ZIP.
     */
    private function buildReadableJsonExport(PDO $pdo): string
    {
        $books = $pdo->query('SELECT * FROM books ORDER BY id ASC')->fetchAll();
        $quotesStmt = $pdo->prepare('SELECT text, page, created_at FROM quotes WHERE book_id = :id ORDER BY id ASC');

        foreach ($books as &$book) {
            $quotesStmt->execute([':id' => (int) $book['id']]);
            $book['quotes'] = $quotesStmt->fetchAll();
        }
        unset($book);

        return (string) json_encode([
            'app'         => 'NeusiiReads',
            'exported_at' => date('c'),
            'total_books' => count($books),
            'books'       => $books,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Conserva només les N còpies automàtiques més recents d'un prefix determinat.
     */
    private function pruneOldBackups(string $prefix, int $keep): void
    {
        $dir = Database::getBackupsDir();
        $files = glob($dir . DIRECTORY_SEPARATOR . $prefix . '_*.db') ?: [];
        if (count($files) <= $keep) {
            return;
        }

        usort($files, static fn(string $a, string $b): int => (filemtime($b) ?: 0) <=> (filemtime($a) ?: 0));
        $toDelete = array_slice($files, $keep);
        foreach ($toDelete as $oldFile) {
            @unlink($oldFile);
        }
    }

    private function countLiveBooks(): int
    {
        return (int) Database::getConnection()
            ->query('SELECT COUNT(*) FROM books WHERE deleted_at IS NULL')
            ->fetchColumn();
    }

    private function detectBackupTypeLabel(string $filename): string
    {
        if (str_starts_with($filename, 'diari_')) {
            return 'Automàtica diària';
        }
        if (str_starts_with($filename, 'premigracio_')) {
            return 'Abans de migració';
        }
        if (str_starts_with($filename, 'abans_restaurar_')) {
            return 'Seguretat pre-restauració';
        }
        return 'Còpia manual';
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return number_format($bytes / (1024 * 1024), 2, ',', '.') . ' MB';
    }

    private function removeDirectoryRecursive(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDirectoryRecursive($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
