<?php
/**
 * Controlador de còpies de seguretat, restauració i Paperera (`BackupController`).
 *
 * Rutes:
 * - GET  /copies                          -> index() (vista HTML)
 * - GET  /copies/descarregar-zip          -> downloadZip() (descarrega .zip complet amb BD + portades + JSON)
 * - GET  /copies/descarregar/{filename}   -> downloadLocal($filename) (descarrega una còpia .db local)
 * - POST /api/backups                     -> createManual() (crea una instantània local ara mateix)
 * - POST /api/backups/restore-upload      -> restoreUpload() (restaura des d'un .zip o .db pujat)
 * - POST /api/backups/restore-local       -> restoreLocal() (restaura una còpia local de data/backups/)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\BackupService;
use App\Models\Book;
use Throwable;

final class BackupController extends Controller
{
    private BackupService $backupService;
    private Book $bookModel;

    public function __construct()
    {
        $this->backupService = new BackupService();
        $this->bookModel = new Book();
    }

    /**
     * GET /copies -> Pàgina de còpies de seguretat i Paperera.
     */
    public function index(): void
    {
        $backups = $this->backupService->listBackups();
        $trashedBooks = $this->bookModel->allTrashed();
        $activeBooks = $this->bookModel->all();
        $activeCount = count($activeBooks);
        $diagnostics = $this->backupService->getStorageDiagnostics();
        $backupStatus = $this->backupService->getExternalBackupStatus($activeCount);

        $this->render('backups/index', [
            'pageTitle'    => 'Còpies de seguretat',
            'activeNav'    => 'backups',
            'pageScripts'  => ['/assets/js/backups.js'],
            'backups'      => $backups,
            'trashedBooks' => $trashedBooks,
            'activeCount'  => $activeCount,
            'diagnostics'  => $diagnostics,
            'backupStatus' => $backupStatus,
        ]);
    }

    /**
     * GET /copies/descarregar-zip -> Genera i envia la còpia completa en format `.zip`.
     */
    public function downloadZip(): void
    {
        try {
            $zipPath = $this->backupService->createFullZipExport();
            $this->backupService->recordZipExport();
            register_shutdown_function(static function () use ($zipPath): void {
                if (is_file($zipPath)) {
                    @unlink($zipPath);
                }
            });
            $downloadName = 'NeusiiReads_copia_' . date('Y-m-d_Hi') . '.zip';

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $downloadName . '"');
            header('Content-Length: ' . (string) filesize($zipPath));
            header('Cache-Control: no-store');

            readfile($zipPath);
            @unlink($zipPath);
            exit;
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error generant ZIP: ' . $e->getMessage());
            http_response_code(500);
            echo 'No s’ha pogut generar la còpia de seguretat.';
            exit;
        }
    }

    /**
     * GET /copies/descarregar/{filename} -> Descarrega un fitxer `.db` concret de `data/backups/`.
     */
    public function downloadLocal(string $filename): void
    {
        if (!BackupService::isSafeBackupFilename($filename)) {
            http_response_code(400);
            exit;
        }

        $fullPath = Database::getBackupsDir() . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($fullPath)) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: application/x-sqlite3');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($fullPath));
        header('Cache-Control: no-store');

        readfile($fullPath);
        exit;
    }

    /**
     * POST /api/backups -> Crea manualment una instantània local dins `data/backups/`.
     */
    public function createManual(): void
    {
        try {
            $filename = $this->backupService->createSnapshot('manual');
            $this->json([
                'message'  => 'Còpia de seguretat creada correctament.',
                'filename' => $filename,
            ], 201);
        } catch (Throwable $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * POST /api/backups/restore-upload -> Restaura des d'un fitxer `.zip` o `.db` pujat.
     */
    public function restoreUpload(): void
    {
        if (!isset($_FILES['backup']) || !is_array($_FILES['backup'])) {
            $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($contentLength > 0) {
                $this->json(['error' => 'El fitxer supera la mida màxima permesa pel servidor (70 MB).'], 413);
            }
            $this->json(['error' => 'No s’ha seleccionat cap fitxer de còpia de seguretat.'], 400);
        }

        $file = $_FILES['backup'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE   => 'El fitxer supera la mida màxima permesa pel servidor (64 MB).',
                UPLOAD_ERR_FORM_SIZE  => 'El fitxer supera la mida màxima permesa.',
                UPLOAD_ERR_PARTIAL    => 'La pujada del fitxer s’ha interromput.',
                UPLOAD_ERR_NO_FILE    => 'No has seleccionat cap fitxer.',
                UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal del servidor.',
                UPLOAD_ERR_CANT_WRITE => 'No s’ha pogut escriure el fitxer al disc.',
            ];
            $msg = $errorMessages[$file['error']] ?? 'Error en pujar el fitxer de còpia de seguretat.';
            $this->json(['error' => $msg], 400);
        }

        try {
            $result = $this->backupService->restoreFromUploadedFile(
                (string) $file['tmp_name'],
                (string) $file['name']
            );

            $this->json([
                'message' => sprintf(
                    'Còpia restaurada correctament! (%d llibres actius, %d portades). S’ha guardat una còpia prèvia d’emergència.',
                    $result['books_restored'],
                    $result['covers_restored']
                ),
                'result' => $result,
            ]);
        } catch (Throwable $e) {
            $this->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/backups/restore-local -> Restaura una còpia automàtica guardada a `data/backups/`.
     */
    public function restoreLocal(): void
    {
        $input = $this->readJsonBody();
        $filename = trim((string) ($input['filename'] ?? ''));

        if ($filename === '') {
            $this->json(['error' => 'Cal indicar el fitxer de còpia que vols restaurar.'], 400);
        }

        try {
            $result = $this->backupService->restoreFromLocalBackup($filename);
            $this->json([
                'message' => sprintf(
                    'Restauració completada (%d llibres). S’ha guardat una còpia prèvia d’emergència per si vols tornar enrere.',
                    $result['books_restored']
                ),
                'result' => $result,
            ]);
        } catch (Throwable $e) {
            $this->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/backups/cleanup-orphans -> Elimina portades locals no referenciades per cap llibre.
     */
    public function cleanupOrphans(): void
    {
        try {
            $result = $this->backupService->cleanupOrphanCovers();
            $count = $result['deleted_count'];
            $message = $count === 0
                ? 'No hi havia cap portada òrfena per eliminar.'
                : ($count === 1
                    ? sprintf('S’ha eliminat 1 portada òrfena (%s alliberats).', $result['freed_human'])
                    : sprintf('S’han eliminat %d portades òrfenes (%s alliberats).', $count, $result['freed_human']));

            $this->json([
                'message' => $message,
                'result'  => $result,
            ]);
        } catch (Throwable $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }
}
