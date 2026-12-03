<?php
/**
 * Classe Core de connexió a la base de dades SQLite mitjançant PDO.
 *
 * Bones pràctiques aplicades:
 * - Patró Singleton (una única connexió reutilitzada per petició HTTP).
 * - Excepcions activades (`PDO::ERRMODE_EXCEPTION`).
 * - Sentències preparades natives (`ATTR_EMULATE_PREPARES => false`).
 * - Claus foranes activades (`PRAGMA foreign_keys = ON`) i mode WAL.
 */

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $instance = null;

    /**
     * Retorna la ruta absoluta al fitxer SQLite (configurable via variable d'entorn DB_PATH).
     */
    public static function getDatabasePath(): string
    {
        $envPath = getenv('DB_PATH');
        if ($envPath !== false && trim($envPath) !== '') {
            return trim($envPath);
        }

        return dirname(__DIR__, 2) . '/data/books.db';
    }

    /**
     * Retorna la ruta absoluta a la carpeta persistent on es guarden les portades pujades.
     */
    public static function getUploadsDir(): string
    {
        $envDir = getenv('UPLOADS_DIR');
        if ($envDir !== false && trim($envDir) !== '') {
            return rtrim(trim($envDir), '/\\');
        }

        return dirname(__DIR__, 2) . '/data/uploads';
    }

    /**
     * Retorna la ruta absoluta a la carpeta de còpies de seguretat automàtiques (`data/backups/`).
     */
    public static function getBackupsDir(): string
    {
        return dirname(self::getDatabasePath()) . '/backups';
    }

    /**
     * Retorna la instància compartida de PDO connectada a SQLite.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $dbPath = self::getDatabasePath();
        $dbDir = dirname($dbPath);

        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Activem claus foranes (perquè ON DELETE CASCADE funcioni a les cites)
        $pdo->exec('PRAGMA foreign_keys = ON;');
        // Mode WAL per a més estabilitat i rendiment contra talls inesperats
        $pdo->exec('PRAGMA journal_mode = WAL;');
        // Espera fins a 5 segons si una altra petició està escrivint (evita errors "database is locked")
        $pdo->exec('PRAGMA busy_timeout = 5000;');

        self::$instance = $pdo;
        return self::$instance;
    }

    /**
     * Tanca la connexió activa (necessari abans de substituir el fitxer SQLite en una restauració).
     */
    public static function resetConnection(): void
    {
        self::$instance = null;
    }
}
