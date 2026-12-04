<?php
/**
 * Servei auxiliar per descarregar i guardar en local portades externes (`CoverStorage`).
 *
 * Quan la usuària selecciona un llibre d'Apple Books / Open Library o enganxa una URL externa,
 * aquesta classe intenta descarregar la imatge a `data/uploads/` amb mesures de seguretat:
 * - Protecció contra SSRF (rebutja IPs privades, loopback o reservades).
 * - Límit estricte de mida (8 MB) i temps d'espera curt.
 * - Validació real del tipus MIME (`finfo`), rebutjant fitxers que no siguin imatges o GIFs d'1×1.
 * - Fallback segur: si falla la descàrrega, retorna `null` i el llibre conserva la URL original sense error.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use finfo;

final class CoverStorage
{
    private const MAX_BYTES = 8 * 1024 * 1024; // 8 MB
    private const MIN_BYTES = 100;             // Evita GIFs transparents d'1x1 (~43 bytes)
    private const TIMEOUT_SECONDS = 8;

    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /**
     * Descarrega una portada externa i la desa a `data/uploads/`.
     * Retorna la ruta local `/uploads/<fitxer>.<ext>` o `null` si no s'ha pogut descarregar.
     */
    public static function downloadExternalCover(string $url): ?string
    {
        if (!function_exists('curl_init') || !self::isSafePublicUrl($url)) {
            return null;
        }

        $uploadsDir = Database::getUploadsDir();
        if (!is_dir($uploadsDir) && !@mkdir($uploadsDir, 0775, true)) {
            return null;
        }

        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'neusiireads_cover_' . bin2hex(random_bytes(8));
        $fp = @fopen($tmpPath, 'wb');
        if ($fp === false) {
            return null;
        }

        $downloadedBytes = 0;
        $abortedForSize = false;

        $ch = curl_init($url);
        if ($ch === false) {
            fclose($fp);
            @unlink($tmpPath);
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => self::TIMEOUT_SECONDS,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_USERAGENT      => 'NeusiiReads/1.1 (Personal Reading Journal)',
            CURLOPT_HTTPHEADER     => ['Accept: image/webp,image/jpeg,image/png,image/gif,*/*;q=0.8'],
            CURLOPT_WRITEFUNCTION  => static function ($curl, string $chunk) use ($fp, &$downloadedBytes, &$abortedForSize): int {
                $len = strlen($chunk);
                $downloadedBytes += $len;
                if ($downloadedBytes > self::MAX_BYTES) {
                    $abortedForSize = true;
                    return 0; // Atura la descàrrega immediatament
                }
                $written = fwrite($fp, $chunk);
                return $written === false ? 0 : $written;
            },
        ]);

        if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
            curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
        }

        $ok = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $effectiveUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        fclose($fp);

        if (
            !$ok
            || $abortedForSize
            || $httpCode < 200
            || $httpCode >= 300
            || $downloadedBytes < self::MIN_BYTES
            || ($effectiveUrl !== '' && !self::isSafePublicUrl($effectiveUrl))
        ) {
            @unlink($tmpPath);
            return null;
        }

        // Validació del tipus MIME real del fitxer descarregat
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        if (!is_string($mime) || !isset(self::ALLOWED_MIMES[$mime])) {
            @unlink($tmpPath);
            return null;
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $filename = 'portada_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destPath = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

        if (@rename($tmpPath, $destPath)) {
            return '/uploads/' . $filename;
        }

        if (@copy($tmpPath, $destPath)) {
            @unlink($tmpPath);
            return '/uploads/' . $filename;
        }

        @unlink($tmpPath);
        return null;
    }

    /**
     * Comprova que la URL sigui http/https i que no resolgui a cap IP privada, loopback ni reservada (anti-SSRF).
     */
    private static function isSafePublicUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower(trim((string) parse_url($url, PHP_URL_HOST)));
        if (($scheme !== 'http' && $scheme !== 'https') || $host === '' || $host === 'localhost') {
            return false;
        }

        // Si el host ja és una IP literal
        $bareHost = trim($host, '[]');
        if (filter_var($bareHost, FILTER_VALIDATE_IP)) {
            return (bool) filter_var(
                $bareHost,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
        }

        $ips = @gethostbynamel($host);
        if (!is_array($ips) || empty($ips)) {
            return false;
        }

        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
