<?php
/**
 * Sistema versionat de migracions per a SQLite amb còpia de seguretat automàtica prèvia.
 *
 * Com funciona:
 * 1. Crea la taula `migrations` si encara no existeix.
 * 2. Detecta si hi ha migracions pendents.
 * 3. Si la base de dades ja té taules i hi ha migracions pendents, crea automàticament
 *    una còpia de seguretat a `data/backups/premigracio_...db` amb `VACUUM INTO` ABANS de tocar res!
 * 4. Executa cada migració pendent dins d'una transacció segura.
 *
 * Com afegir una migració nova en el futur (sense perdre dades de la usuària):
 *   Afegeix una nova entrada a `$migrations` amb un número superior (ex: '003_...').
 *   En fer `git pull && docker compose up -d --build`, `entrypoint.sh` farà còpia de seguretat
 *   i aplicarà la migració automàticament.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/Database.php';
require_once dirname(__DIR__) . '/app/Models/BackupService.php';

use App\Core\Database;
use App\Models\BackupService;

/**
 * Executa totes les migracions pendents de manera idempotent i segura.
 *
 * @return array<int, string> Llista de versions aplicades en aquesta execució.
 */
function runMigrations(?PDO $pdo = null, bool $verbose = false): array
{
    $pdo = $pdo ?? Database::getConnection();

    // 1. Taula de control de versions de l'esquema
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS migrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            version TEXT NOT NULL UNIQUE,
            description TEXT NOT NULL,
            executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 2. Definició ordenada de totes les migracions del projecte
    $migrations = [
        '001_esquema_inicial' => [
            'description' => 'Crea les taules books i quotes amb índexs i claus foranes',
            'sql' => [
                "CREATE TABLE IF NOT EXISTS books (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    title TEXT NOT NULL,
                    author TEXT NOT NULL,
                    isbn TEXT DEFAULT NULL,
                    published_year INTEGER DEFAULT NULL,
                    cover_url TEXT DEFAULT NULL,
                    status TEXT NOT NULL DEFAULT 'PER_LLEGIR',
                    format TEXT NOT NULL DEFAULT 'PAPER',
                    genres TEXT NOT NULL DEFAULT '',
                    page_count INTEGER DEFAULT NULL,
                    start_date TEXT DEFAULT NULL,
                    end_date TEXT DEFAULT NULL,
                    rating REAL DEFAULT NULL,
                    review TEXT NOT NULL DEFAULT '',
                    notes TEXT NOT NULL DEFAULT '',
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                );",
                "CREATE INDEX IF NOT EXISTS idx_books_status ON books(status);",
                "CREATE INDEX IF NOT EXISTS idx_books_rating ON books(rating);",
                "CREATE TABLE IF NOT EXISTS quotes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    book_id INTEGER NOT NULL,
                    text TEXT NOT NULL,
                    page INTEGER DEFAULT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
                );",
                "CREATE INDEX IF NOT EXISTS idx_quotes_book_id ON quotes(book_id);",
            ],
        ],
        '002_afegir_paperera' => [
            'description' => 'Afegeix deleted_at a books per a la Paperera (esborrat recuperable)',
            'sql' => [
                "ALTER TABLE books ADD COLUMN deleted_at DATETIME DEFAULT NULL;",
                "CREATE INDEX IF NOT EXISTS idx_books_deleted_at ON books(deleted_at);",
            ],
        ],
        '003_afegir_reptes_lectura' => [
            'description' => 'Crea la taula reading_goals per al repte anual de lectura',
            'sql' => [
                "CREATE TABLE IF NOT EXISTS reading_goals (
                    year INTEGER PRIMARY KEY,
                    target_books INTEGER NOT NULL,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                );",
            ],
        ],
        '004_afegir_progres_i_capitols' => [
            'description' => 'Afegeix chapter_count i current_page a books per a capítols totals i progrés de lectura',
            'sql' => [
                "ALTER TABLE books ADD COLUMN chapter_count INTEGER DEFAULT NULL;",
                "ALTER TABLE books ADD COLUMN current_page INTEGER DEFAULT NULL;",
            ],
        ],
        '005_afegir_sagues' => [
            'description' => 'Afegeix series_name i series_number a books per al suport de sagues i sèries',
            'sql' => [
                "ALTER TABLE books ADD COLUMN series_name TEXT DEFAULT NULL;",
                "ALTER TABLE books ADD COLUMN series_number REAL DEFAULT NULL;",
                "CREATE INDEX IF NOT EXISTS idx_books_series_name ON books(series_name);",
            ],
        ],
        '006_afegir_rerelectures_i_inventari' => [
            'description' => 'Afegeix inventari de casa (is_owned, shelf_location, lent_to) i taula reading_sessions per a rerelectures',
            'sql' => [
                "ALTER TABLE books ADD COLUMN is_owned INTEGER NOT NULL DEFAULT 0;",
                "ALTER TABLE books ADD COLUMN shelf_location TEXT DEFAULT NULL;",
                "ALTER TABLE books ADD COLUMN lent_to TEXT DEFAULT NULL;",
                "CREATE INDEX IF NOT EXISTS idx_books_is_owned ON books(is_owned);",
                "CREATE TABLE IF NOT EXISTS reading_sessions (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    book_id INTEGER NOT NULL,
                    start_date TEXT DEFAULT NULL,
                    end_date TEXT DEFAULT NULL,
                    rating REAL DEFAULT NULL,
                    notes TEXT NOT NULL DEFAULT '',
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
                );",
                "CREATE INDEX IF NOT EXISTS idx_reading_sessions_book_id ON reading_sessions(book_id);",
            ],
        ],
        '007_afegir_prestecs_rebuts' => [
            'description' => 'Afegeix borrowed_from a books per controlar llibres que ens han prestat',
            'sql' => [
                "ALTER TABLE books ADD COLUMN borrowed_from TEXT DEFAULT NULL;",
                "CREATE INDEX IF NOT EXISTS idx_books_borrowed_from ON books(borrowed_from);",
            ],
        ],
    ];

    // 3. Consultem quines migracions ja s'han aplicat prèviament
    $stmt = $pdo->query('SELECT version FROM migrations');
    $executed = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));

    $pending = array_filter(
        $migrations,
        static fn(string $version): bool => !isset($executed[$version]),
        ARRAY_FILTER_USE_KEY
    );

    if (empty($pending)) {
        if ($verbose) {
            echo "[Migracions] La base de dades ja està actualitzada.\n";
        }
        return [];
    }

    // 4. Si ja existia la taula `books`, fem còpia de seguretat automàtica abans de migrar!
    $hasExistingBooksTable = (bool) $pdo
        ->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'books'")
        ->fetchColumn();

    if ($hasExistingBooksTable) {
        try {
            $backupService = new BackupService();
            $backupFile = $backupService->createSnapshot('premigracio');
            if ($verbose) {
                echo "[Migracions] Còpia de seguretat prèvia creada: data/backups/{$backupFile}\n";
            }
        } catch (Throwable $e) {
            if ($verbose) {
                fwrite(STDERR, "[Migracions] Avís: no s'ha pogut crear la còpia prèvia: " . $e->getMessage() . "\n");
            }
        }
    }

    // 5. Apliquem cada migració pendent dins d'una transacció atòmica
    $appliedNow = [];

    foreach ($pending as $version => $migration) {
        if ($verbose) {
            echo "[Migracions] Aplicant {$version}: {$migration['description']}...\n";
        }

        try {
            $pdo->beginTransaction();

            foreach ($migration['sql'] as $query) {
                $pdo->exec($query);
            }

            $insertStmt = $pdo->prepare(
                'INSERT INTO migrations (version, description) VALUES (:version, :description)'
            );
            $insertStmt->execute([
                ':version'     => $version,
                ':description' => $migration['description'],
            ]);

            $pdo->commit();
            $appliedNow[] = $version;

            if ($verbose) {
                echo "[Migracions] OK -> {$version}\n";
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException(
                "Error aplicant la migració {$version}: " . $e->getMessage(),
                0,
                $e
            );
        }
    }

    return $appliedNow;
}

// Execució directa des de CLI (cridat per entrypoint.sh en arrencar el contenidor)
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        runMigrations(null, true);

        // També garantim la còpia automàtica diària en arrencar el contenidor
        $backupService = new BackupService();
        $dailyFile = $backupService->ensureDailyBackup();
        if ($dailyFile !== null) {
            echo "[Còpies] Còpia automàtica diària creada: data/backups/{$dailyFile}\n";
        }

        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, "[Migracions] ERROR: " . $e->getMessage() . "\n");
        exit(1);
    }
}
