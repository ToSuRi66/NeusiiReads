<?php
/**
 * Controlador de pujada i servei segur de portades (`UploadController`).
 *
 * Com que `data/` queda completament fora del DocumentRoot (`public/`),
 * aquest controlador s'encarrega de:
 * - `POST /api/uploads` -> validar i desar la portada a `data/uploads/`.
 * - `GET  /uploads/{filename}` -> servir la imatge amb capçaleres MIME segures (mai executa PHP).
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use finfo;

final class UploadController extends Controller
{
    private const MAX_BYTES = 8 * 1024 * 1024; // 8 MB

    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    private const EXT_TO_MIME = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
    ];

    /**
     * POST /api/uploads -> Valida i guarda una imatge de portada a `data/uploads/`.
     */
    public function store(): void
    {
        if (!isset($_FILES['cover']) || !is_array($_FILES['cover'])) {
            $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($contentLength > 0) {
                $this->json(['error' => 'La imatge supera la mida màxima permesa pel servidor.'], 413);
            }
            $this->json(['error' => 'No s’ha rebut cap imatge de portada.'], 400);
        }

        $file = $_FILES['cover'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE   => 'La imatge supera la mida màxima permesa pel servidor.',
                UPLOAD_ERR_FORM_SIZE  => 'La imatge supera la mida màxima permesa.',
                UPLOAD_ERR_PARTIAL    => 'La pujada de la imatge s’ha interromput.',
                UPLOAD_ERR_NO_FILE    => 'No has seleccionat cap fitxer.',
                UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal del servidor.',
                UPLOAD_ERR_CANT_WRITE => 'No s’ha pogut guardar el fitxer al disc.',
            ];
            $msg = $errorMessages[$file['error']] ?? 'Error desconegut en pujar la imatge.';
            $this->json(['error' => $msg], 400);
        }

        if ((int) $file['size'] > self::MAX_BYTES) {
            $this->json(['error' => 'La imatge és massa gran (màxim 8 MB).'], 413);
        }

        // Validació del tipus MIME real del contingut (no ens fiem mai de l'extensió)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file((string) $file['tmp_name']);

        if (!is_string($mimeType) || !isset(self::ALLOWED_MIMES[$mimeType])) {
            $this->json(['error' => 'Format d’imatge no suportat. Fes servir JPG, PNG, WebP o GIF.'], 415);
        }

        $uploadsDir = Database::getUploadsDir();
        if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0775, true)) {
            $this->json(['error' => 'No s’ha pogut crear la carpeta de pujades.'], 500);
        }

        $extension = self::ALLOWED_MIMES[$mimeType];
        $filename = 'portada_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
        $destination = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
            $this->json(['error' => 'No s’ha pogut guardar la portada a la carpeta persistent.'], 500);
        }

        $this->json([
            'message' => 'Portada pujada correctament.',
            'url'     => '/uploads/' . $filename,
        ], 201);
    }

    /**
     * GET /uploads/{filename} -> Serveix de manera segura una portada emmagatzemada a `data/uploads/`.
     */
    public function show(string $filename): void
    {
        // Nom estrictament validat contra path traversal (`../`)
        if (!preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif)$/i', $filename, $matches)) {
            http_response_code(400);
            exit;
        }

        $fullPath = Database::getUploadsDir() . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($fullPath)) {
            http_response_code(404);
            exit;
        }

        $ext = strtolower($matches[1]);
        $mime = self::EXT_TO_MIME[$ext] ?? 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($fullPath));
        header('Cache-Control: public, max-age=604800');
        header('X-Content-Type-Options: nosniff');

        readfile($fullPath);
        exit;
    }

    /**
     * DELETE /api/uploads/{filename} -> Elimina una portada pujada si cap llibre (ni a la paperera) la fa servir.
     */
    public function destroy(string $filename): void
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif)$/i', $filename)) {
            $this->json(['error' => 'Nom de fitxer no vàlid.'], 400);
        }

        $coverUrl = '/uploads/' . $filename;
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM books WHERE cover_url = :cover_url');
        $stmt->execute([':cover_url' => $coverUrl]);

        if ((int) $stmt->fetchColumn() > 0) {
            $this->json(['deleted' => false, 'reason' => 'in_use']);
        }

        $fullPath = Database::getUploadsDir() . DIRECTORY_SEPARATOR . $filename;
        $deleted = is_file($fullPath) && @unlink($fullPath);

        $this->json(['deleted' => $deleted]);
    }
}
