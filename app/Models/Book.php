<?php
/**
 * Model `Book`: encapsula tota la lògica d'accés a dades i regles de domini dels llibres.
 *
 * Responsabilitats (capa Model en MVC):
 * - Consultes CRUD a SQLite sempre mitjançant sentències preparades amb PDO.
 * - Esborrat segur a la Paperera (`deleted_at`) amb possibilitat de restauració o eliminació definitiva.
 * - Validació i sanejament dels camps d'un llibre.
 * - Càlcul de les estadístiques de la biblioteca.
 * - Activació silenciosa de la còpia automàtica diària en guardar canvis.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use PDO;

final class Book
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Retorna tots els llibres actius (no enviats a la paperera), ordenats per darrera actualització.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM books WHERE deleted_at IS NULL ORDER BY updated_at DESC, id DESC'
        );
        return array_map([$this, 'formatRow'], $stmt->fetchAll());
    }

    /**
     * Retorna tots els llibres que són a la Paperera (recuperables amb un clic).
     *
     * @return array<int, array<string, mixed>>
     */
    public function allTrashed(): array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM books WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC'
        );
        return array_map([$this, 'formatRow'], $stmt->fetchAll());
    }

    /**
     * Cerca un llibre pel seu identificador (per defecte només els actius).
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id, bool $includeTrashed = false): ?array
    {
        $sql = $includeTrashed
            ? 'SELECT * FROM books WHERE id = :id'
            : 'SELECT * FROM books WHERE id = :id AND deleted_at IS NULL';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->formatRow($row) : null;
    }

    /**
     * Crea un llibre nou i, opcionalment, les seves cites inicials dins d'una transacció.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function create(array $input): array
    {
        $data = $this->validatePayload($input);
        $data['cover_url'] = $this->localizeExternalCoverIfNeeded($data['cover_url']);

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO books (
                    title, author, isbn, published_year, cover_url, status, format,
                    genres, page_count, chapter_count, current_page, start_date, end_date, rating, review, notes
                ) VALUES (
                    :title, :author, :isbn, :published_year, :cover_url, :status, :format,
                    :genres, :page_count, :chapter_count, :current_page, :start_date, :end_date, :rating, :review, :notes
                )
            ");

            $stmt->execute([
                ':title'          => $data['title'],
                ':author'         => $data['author'],
                ':isbn'           => $data['isbn'],
                ':published_year' => $data['published_year'],
                ':cover_url'      => $data['cover_url'],
                ':status'         => $data['status'],
                ':format'         => $data['format'],
                ':genres'         => $data['genres'],
                ':page_count'     => $data['page_count'],
                ':chapter_count'  => $data['chapter_count'],
                ':current_page'   => $data['current_page'],
                ':start_date'     => $data['start_date'],
                ':end_date'       => $data['end_date'],
                ':rating'         => $data['rating'],
                ':review'         => $data['review'],
                ':notes'          => $data['notes'],
            ]);

            $newId = (int) $this->pdo->lastInsertId();

            if (!empty($input['quotes']) && is_array($input['quotes'])) {
                $quoteModel = new Quote($this->pdo);
                foreach ($input['quotes'] as $quoteItem) {
                    if (!is_array($quoteItem)) {
                        continue;
                    }
                    $qText = trim((string) ($quoteItem['text'] ?? ''));
                    if ($qText === '') {
                        continue;
                    }
                    $qPage = isset($quoteItem['page']) && $quoteItem['page'] !== '' && is_numeric($quoteItem['page'])
                        ? max(1, (int) $quoteItem['page'])
                        : null;

                    $quoteModel->insertRaw($newId, $qText, $qPage);
                }
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        // Garanteix una còpia automàtica del dia d'avui en segon pla
        $this->triggerDailyBackupSafely();

        return $this->find($newId) ?? $data;
    }

    /**
     * Actualitza un llibre existent (suporta tant PUT complet com PATCH parcial).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>|null Retorna null si el llibre no existeix.
     */
    public function update(int $id, array $input, bool $partial = false): ?array
    {
        $existing = $this->find($id);
        if ($existing === null) {
            return null;
        }

        $merged = $partial ? array_merge($existing, $input) : $input;
        $data = $this->validatePayload($merged);

        if (!$partial || array_key_exists('cover_url', $input)) {
            $data['cover_url'] = $this->localizeExternalCoverIfNeeded($data['cover_url']);
        }

        $stmt = $this->pdo->prepare("
            UPDATE books SET
                title = :title,
                author = :author,
                isbn = :isbn,
                published_year = :published_year,
                cover_url = :cover_url,
                status = :status,
                format = :format,
                genres = :genres,
                page_count = :page_count,
                chapter_count = :chapter_count,
                current_page = :current_page,
                start_date = :start_date,
                end_date = :end_date,
                rating = :rating,
                review = :review,
                notes = :notes,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND deleted_at IS NULL
        ");

        $stmt->execute([
            ':title'          => $data['title'],
            ':author'         => $data['author'],
            ':isbn'           => $data['isbn'],
            ':published_year' => $data['published_year'],
            ':cover_url'      => $data['cover_url'],
            ':status'         => $data['status'],
            ':format'         => $data['format'],
            ':genres'         => $data['genres'],
            ':page_count'     => $data['page_count'],
            ':chapter_count'  => $data['chapter_count'],
            ':current_page'   => $data['current_page'],
            ':start_date'     => $data['start_date'],
            ':end_date'       => $data['end_date'],
            ':rating'         => $data['rating'],
            ':review'         => $data['review'],
            ':notes'          => $data['notes'],
            ':id'             => $id,
        ]);

        if ($existing['cover_url'] !== $data['cover_url']) {
            $this->cleanupOrphanCover($existing['cover_url']);
        }

        $this->triggerDailyBackupSafely();

        return $this->find($id);
    }

    /**
     * Mou un llibre a la Paperera (esborrat suau recuperable: manté cites i portada intactes).
     */
    public function softDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE books SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Restaura un llibre des de la Paperera cap a la prestatgeria.
     */
    public function restore(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE books SET deleted_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Elimina definitivament un llibre (juntament amb les seves cites i portada local si és òrfena).
     */
    public function forceDelete(int $id): bool
    {
        $existing = $this->find($id, true);
        if ($existing === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('DELETE FROM books WHERE id = :id');
        $stmt->execute([':id' => $id]);

        $this->cleanupOrphanCover($existing['cover_url']);
        return true;
    }

    /**
     * Actualitza la marca temporal `updated_at` d'un llibre.
     */
    public function touch(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE books SET updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Retorna tots els gèneres únics utilitzats als llibres actius, ordenats alfabèticament.
     *
     * @return array<int, string>
     */
    public function allUsedGenres(): array
    {
        $stmt = $this->pdo->query(
            "SELECT genres FROM books WHERE deleted_at IS NULL AND genres != ''"
        );

        $genreSet = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $rawGenres) {
            foreach (parseGenres((string) $rawGenres) as $genre) {
                $key = mb_strtolower($genre, 'UTF-8');
                if (!isset($genreSet[$key])) {
                    $genreSet[$key] = $genre;
                }
            }
        }

        $all = array_values($genreSet);
        natcasesort($all);
        return array_values($all);
    }

    /**
     * Calcula les estadístiques bàsiques de lectura per a la capçalera de la prestatgeria.
     *
     * @param array<int, array<string, mixed>> $books
     * @return array<string, mixed>
     */
    public function computeStats(array $books): array
    {
        $currentYear = (int) date('Y');
        $readThisYear = 0;
        $totalPagesRead = 0;
        $currentlyReading = 0;
        $countsByStatus = [
            'LLEGINT'    => 0,
            'LLEGIT'     => 0,
            'PER_LLEGIR' => 0,
            'ABANDONAT'  => 0,
            'DESITJAT'   => 0,
        ];
        $genreSet = [];

        foreach ($books as $book) {
            $status = (string) ($book['status'] ?? 'PER_LLEGIR');
            if (isset($countsByStatus[$status])) {
                $countsByStatus[$status]++;
            }

            if ($status === 'LLEGINT') {
                $currentlyReading++;
            }

            if ($status === 'LLEGIT') {
                $pages = (int) ($book['page_count'] ?? 0);
                if ($pages > 0) {
                    $totalPagesRead += $pages;
                }

                $refDate = !empty($book['end_date'])
                    ? (string) $book['end_date']
                    : (string) ($book['created_at'] ?? '');
                if ($refDate !== '' && (int) substr($refDate, 0, 4) === $currentYear) {
                    $readThisYear++;
                }
            }

            foreach (parseGenres((string) ($book['genres'] ?? '')) as $genre) {
                $genreSet[mb_strtolower($genre, 'UTF-8')] = $genre;
            }
        }

        $allGenres = array_values($genreSet);
        natcasesort($allGenres);

        return [
            'current_year'      => $currentYear,
            'read_this_year'    => $readThisYear,
            'total_pages_read'  => $totalPagesRead,
            'currently_reading' => $currentlyReading,
            'total_books'       => count($books),
            'counts_by_status'  => $countsByStatus,
            'all_genres'        => array_values($allGenres),
        ];
    }

    /**
     * Valida i normalitza les dades d'entrada d'un llibre.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function validatePayload(array $input): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $author = trim((string) ($input['author'] ?? ''));

        if ($title === '') {
            throw new InvalidArgumentException('El títol del llibre és obligatori.');
        }
        if ($author === '') {
            throw new InvalidArgumentException("L'autor o autora del llibre és obligatori.");
        }

        $status = (string) ($input['status'] ?? 'PER_LLEGIR');
        if (!array_key_exists($status, BOOK_STATUSES)) {
            $status = 'PER_LLEGIR';
        }

        $format = (string) ($input['format'] ?? 'PAPER');
        if (!array_key_exists($format, BOOK_FORMATS)) {
            $format = 'PAPER';
        }

        $isbnRaw = trim((string) ($input['isbn'] ?? ''));
        $isbn = $isbnRaw !== '' ? mb_substr($isbnRaw, 0, 32, 'UTF-8') : null;

        $publishedYear = null;
        if (isset($input['published_year']) && $input['published_year'] !== '' && is_numeric($input['published_year'])) {
            $yearVal = (int) $input['published_year'];
            if ($yearVal >= 1 && $yearVal <= 2100) {
                $publishedYear = $yearVal;
            }
        }

        $pageCount = null;
        if (isset($input['page_count']) && $input['page_count'] !== '' && is_numeric($input['page_count'])) {
            $pagesVal = (int) $input['page_count'];
            if ($pagesVal > 0 && $pagesVal <= 50000) {
                $pageCount = $pagesVal;
            }
        }

        $chapterCount = null;
        if (isset($input['chapter_count']) && $input['chapter_count'] !== '' && is_numeric($input['chapter_count'])) {
            $chaptersVal = (int) $input['chapter_count'];
            if ($chaptersVal > 0 && $chaptersVal <= 5000) {
                $chapterCount = $chaptersVal;
            }
        }

        $currentPage = null;
        if (isset($input['current_page']) && $input['current_page'] !== '' && is_numeric($input['current_page'])) {
            $curPageVal = (int) $input['current_page'];
            if ($curPageVal < 0 || $curPageVal > 50000) {
                throw new InvalidArgumentException('La pàgina actual ha de ser un número positiu.');
            }
            if ($curPageVal > 0) {
                $currentPage = $curPageVal;
            }
        }

        if ($currentPage !== null && $pageCount !== null && $currentPage > $pageCount) {
            throw new InvalidArgumentException(
                "La pàgina actual ({$currentPage}) no pot superar el total de pàgines del llibre ({$pageCount})."
            );
        }

        $startDate = sanitizeDate(isset($input['start_date']) ? (string) $input['start_date'] : null);
        $endDate = sanitizeDate(isset($input['end_date']) ? (string) $input['end_date'] : null);
        if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
            throw new InvalidArgumentException("La data de finalització no pot ser anterior a la data d'inici.");
        }

        return [
            'title'          => mb_substr($title, 0, 255, 'UTF-8'),
            'author'         => mb_substr($author, 0, 255, 'UTF-8'),
            'isbn'           => $isbn,
            'published_year' => $publishedYear,
            'cover_url'      => sanitizeCoverUrl(isset($input['cover_url']) ? (string) $input['cover_url'] : null),
            'status'         => $status,
            'format'         => $format,
            'genres'         => normalizeGenres((string) ($input['genres'] ?? '')),
            'page_count'     => $pageCount,
            'chapter_count'  => $chapterCount,
            'current_page'   => $currentPage,
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'rating'         => sanitizeRating($input['rating'] ?? null),
            'review'         => trim((string) ($input['review'] ?? '')),
            'notes'          => trim((string) ($input['notes'] ?? '')),
        ];
    }

    /**
     * Converteix una fila crua de SQLite a tipus PHP estrictes.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRow(array $row): array
    {
        return [
            'id'             => (int) $row['id'],
            'title'          => (string) $row['title'],
            'author'         => (string) $row['author'],
            'isbn'           => $row['isbn'] !== null ? (string) $row['isbn'] : null,
            'published_year' => $row['published_year'] !== null ? (int) $row['published_year'] : null,
            'cover_url'      => $row['cover_url'] !== null ? sanitizeCoverUrl((string) $row['cover_url']) : null,
            'status'         => (string) $row['status'],
            'format'         => (string) $row['format'],
            'genres'         => (string) $row['genres'],
            'page_count'     => $row['page_count'] !== null ? (int) $row['page_count'] : null,
            'chapter_count'  => isset($row['chapter_count']) && $row['chapter_count'] !== null ? (int) $row['chapter_count'] : null,
            'current_page'   => isset($row['current_page']) && $row['current_page'] !== null ? (int) $row['current_page'] : null,
            'start_date'     => $row['start_date'] !== null ? (string) $row['start_date'] : null,
            'end_date'       => $row['end_date'] !== null ? (string) $row['end_date'] : null,
            'rating'         => $row['rating'] !== null ? (float) $row['rating'] : null,
            'review'         => (string) $row['review'],
            'notes'          => (string) $row['notes'],
            'created_at'     => (string) $row['created_at'],
            'updated_at'     => (string) $row['updated_at'],
            'deleted_at'     => isset($row['deleted_at']) && $row['deleted_at'] !== null ? (string) $row['deleted_at'] : null,
        ];
    }

    /**
     * Si la portada és una URL externa (`http`/`https`), intenta guardar-la en local a `data/uploads/`.
     * Si falla per qualsevol motiu, conserva la URL original sense interrompre el guardat.
     */
    private function localizeExternalCoverIfNeeded(?string $coverUrl): ?string
    {
        if ($coverUrl === null || str_starts_with($coverUrl, '/uploads/')) {
            return $coverUrl;
        }

        $localUrl = CoverStorage::downloadExternalCover($coverUrl);
        return $localUrl ?? $coverUrl;
    }

    /**
     * Esborra del disc una portada local pujada manualment si cap altre llibre (ni a la paperera) la fa servir.
     */
    private function cleanupOrphanCover(?string $coverUrl): void
    {
        if ($coverUrl === null || !str_starts_with($coverUrl, '/uploads/')) {
            return;
        }

        $checkStmt = $this->pdo->prepare('SELECT COUNT(*) FROM books WHERE cover_url = :cover_url');
        $checkStmt->execute([':cover_url' => $coverUrl]);
        if ((int) $checkStmt->fetchColumn() > 0) {
            return;
        }

        $filename = basename($coverUrl);
        $fullPath = Database::getUploadsDir() . DIRECTORY_SEPARATOR . $filename;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * Crea la còpia diària automàtica si encara no s'ha fet avui (sense interrompre mai el guardat si fallés).
     */
    private function triggerDailyBackupSafely(): void
    {
        try {
            $backupService = new BackupService();
            $backupService->ensureDailyBackup();
        } catch (\Throwable) {
            // Mai bloquegem el guardat d'un llibre per un error auxiliar
        }
    }
}
