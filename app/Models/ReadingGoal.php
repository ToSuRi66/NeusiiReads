<?php
/**
 * Model `ReadingGoal`: gestiona els objectius anuals de lectura a la taula `reading_goals`.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use PDO;

final class ReadingGoal
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Retorna l'objectiu de llibres per a un any concret, o `null` si no s'ha definit.
     */
    public function findByYear(int $year): ?int
    {
        try {
            $stmt = $this->pdo->prepare('SELECT target_books FROM reading_goals WHERE year = :year');
            $stmt->execute([':year' => $year]);
            $value = $stmt->fetchColumn();
            return $value !== false ? (int) $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Crea o actualitza l'objectiu anual de lectura (entre 1 i 1000 llibres).
     */
    public function upsert(int $year, int $targetBooks): int
    {
        if ($year < 1990 || $year > 2100) {
            throw new InvalidArgumentException("L'any del repte no és vàlid.");
        }
        if ($targetBooks < 1 || $targetBooks > 1000) {
            throw new InvalidArgumentException("L'objectiu ha de ser entre 1 i 1.000 llibres.");
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO reading_goals (year, target_books, updated_at)
            VALUES (:year, :target_books, CURRENT_TIMESTAMP)
            ON CONFLICT(year) DO UPDATE SET
                target_books = excluded.target_books,
                updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            ':year'         => $year,
            ':target_books' => $targetBooks,
        ]);

        return $targetBooks;
    }

    /**
     * Esborra l'objectiu d'un any concret.
     */
    public function delete(int $year): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM reading_goals WHERE year = :year');
        $stmt->execute([':year' => $year]);
    }
}
