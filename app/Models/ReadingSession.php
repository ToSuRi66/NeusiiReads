<?php
/**
 * Model `ReadingSession`: gestiona l'historial de lectures anteriors (rerelectures) d'un llibre.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use PDO;

final class ReadingSession
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Retorna totes les lectures arxivades d'un llibre ordenades cronològicament (de més antiga a més recent).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByBookId(int $bookId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, book_id, start_date, end_date, rating, notes, created_at
             FROM reading_sessions
             WHERE book_id = :book_id
             ORDER BY COALESCE(end_date, start_date, created_at) ASC, id ASC'
        );
        $stmt->execute([':book_id' => $bookId]);

        return array_map([$this, 'formatRow'], $stmt->fetchAll());
    }

    /**
     * Retorna totes les lectures arxivades de llibres actius (per a estadístiques i repte anual).
     *
     * @return array<int, array<string, mixed>>
     */
    public function allForActiveBooks(): array
    {
        $stmt = $this->pdo->query("
            SELECT rs.id, rs.book_id, rs.start_date, rs.end_date, rs.rating, rs.notes, rs.created_at
            FROM reading_sessions rs
            INNER JOIN books b ON b.id = rs.book_id
            WHERE b.deleted_at IS NULL
            ORDER BY COALESCE(rs.end_date, rs.start_date, rs.created_at) ASC, rs.id ASC
        ");

        return array_map([$this, 'formatRow'], $stmt->fetchAll());
    }

    /**
     * Cerca una sessió de lectura concreta pel seu identificador.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, book_id, start_date, end_date, rating, notes, created_at FROM reading_sessions WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->formatRow($row) : null;
    }

    /**
     * Crea una entrada a l'historial de lectures d'un llibre.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function create(int $bookId, array $input): array
    {
        $startDate = sanitizeDate(isset($input['start_date']) ? (string) $input['start_date'] : null);
        $endDate = sanitizeDate(isset($input['end_date']) ? (string) $input['end_date'] : null);
        if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
            throw new InvalidArgumentException("La data de finalització no pot ser anterior a la data d'inici.");
        }

        $rating = sanitizeRating($input['rating'] ?? null);
        $notes = trim((string) ($input['notes'] ?? ''));

        if ($startDate === null && $endDate === null && $rating === null && $notes === '') {
            throw new InvalidArgumentException('Indica almenys una data, una puntuació o una nota per a la lectura.');
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO reading_sessions (book_id, start_date, end_date, rating, notes)
            VALUES (:book_id, :start_date, :end_date, :rating, :notes)
        ");
        $stmt->execute([
            ':book_id'    => $bookId,
            ':start_date' => $startDate,
            ':end_date'   => $endDate,
            ':rating'     => $rating,
            ':notes'      => mb_substr($notes, 0, 1000, 'UTF-8'),
        ]);

        $newId = (int) $this->pdo->lastInsertId();
        $bookModel = new Book($this->pdo);
        $bookModel->touch($bookId);

        return $this->find($newId) ?? [
            'id'         => $newId,
            'book_id'    => $bookId,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'rating'     => $rating,
            'notes'      => $notes,
        ];
    }

    /**
     * Elimina una sessió de lectura de l'historial.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM reading_sessions WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRow(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'book_id'    => (int) $row['book_id'],
            'start_date' => $row['start_date'] !== null ? (string) $row['start_date'] : null,
            'end_date'   => $row['end_date'] !== null ? (string) $row['end_date'] : null,
            'rating'     => $row['rating'] !== null ? (float) $row['rating'] : null,
            'notes'      => (string) ($row['notes'] ?? ''),
            'created_at' => (string) $row['created_at'],
        ];
    }
}
