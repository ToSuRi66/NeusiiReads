<?php
/**
 * Model `Quote`: encapsula l'accés a dades de les cites preferides associades a cada llibre.
 * Utilitza sempre sentències preparades amb PDO per protegir contra SQL Injection.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use PDO;

final class Quote
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Retorna totes les cites d'un llibre concret ordenades de més recent a més antiga.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByBookId(int $bookId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, book_id, text, page, created_at FROM quotes WHERE book_id = :book_id ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute([':book_id' => $bookId]);

        return array_map([$this, 'formatRow'], $stmt->fetchAll());
    }

    /**
     * Cerca una cita concreta pel seu identificador.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, book_id, text, page, created_at FROM quotes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->formatRow($row) : null;
    }

    /**
     * Valida i crea una cita nova per a un llibre existent.
     *
     * @return array<string, mixed>
     */
    public function create(int $bookId, string $text, mixed $pageInput = null): array
    {
        $cleanText = trim($text);
        if ($cleanText === '') {
            throw new InvalidArgumentException('El text de la cita no pot estar buit.');
        }

        $page = null;
        if ($pageInput !== null && $pageInput !== '' && is_numeric($pageInput)) {
            $pageVal = (int) $pageInput;
            if ($pageVal > 0 && $pageVal <= 50000) {
                $page = $pageVal;
            }
        }

        $newId = $this->insertRaw($bookId, $cleanText, $page);

        $bookModel = new Book($this->pdo);
        $bookModel->touch($bookId);

        return $this->find($newId) ?? [
            'id'      => $newId,
            'book_id' => $bookId,
            'text'    => $cleanText,
            'page'    => $page,
        ];
    }

    /**
     * Insereix una cita directament (reutilitzat també dins transaccions de `Book::create`).
     */
    public function insertRaw(int $bookId, string $text, ?int $page): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO quotes (book_id, text, page) VALUES (:book_id, :text, :page)'
        );
        $stmt->execute([
            ':book_id' => $bookId,
            ':text'    => $text,
            ':page'    => $page,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Elimina una cita pel seu identificador.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM quotes WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Converteix una fila de SQLite a tipus estrictes.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRow(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'book_id'    => (int) $row['book_id'],
            'text'       => (string) $row['text'],
            'page'       => $row['page'] !== null ? (int) $row['page'] : null,
            'created_at' => (string) $row['created_at'],
        ];
    }
}
