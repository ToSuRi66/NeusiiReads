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
                    genres, page_count, chapter_count, current_page, series_name, series_number,
                    is_owned, shelf_location, lent_to, borrowed_from,
                    start_date, end_date, rating, review, notes
                ) VALUES (
                    :title, :author, :isbn, :published_year, :cover_url, :status, :format,
                    :genres, :page_count, :chapter_count, :current_page, :series_name, :series_number,
                    :is_owned, :shelf_location, :lent_to, :borrowed_from,
                    :start_date, :end_date, :rating, :review, :notes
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
                ':series_name'    => $data['series_name'],
                ':series_number'  => $data['series_number'],
                ':is_owned'       => $data['is_owned'] ? 1 : 0,
                ':shelf_location' => $data['shelf_location'],
                ':lent_to'        => $data['lent_to'],
                ':borrowed_from'  => $data['borrowed_from'],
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
                series_name = :series_name,
                series_number = :series_number,
                is_owned = :is_owned,
                shelf_location = :shelf_location,
                lent_to = :lent_to,
                borrowed_from = :borrowed_from,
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
            ':series_name'    => $data['series_name'],
            ':series_number'  => $data['series_number'],
            ':is_owned'       => $data['is_owned'] ? 1 : 0,
            ':shelf_location' => $data['shelf_location'],
            ':lent_to'        => $data['lent_to'],
            ':borrowed_from'  => $data['borrowed_from'],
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
     * Retorna tots els noms de sagues/sèries únics utilitzats als llibres actius, ordenats alfabèticament.
     *
     * @return array<int, string>
     */
    public function allUsedSeries(): array
    {
        $stmt = $this->pdo->query(
            "SELECT DISTINCT series_name FROM books WHERE deleted_at IS NULL AND series_name IS NOT NULL AND TRIM(series_name) != ''"
        );

        $seriesSet = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $raw) {
            $clean = trim((string) $raw);
            if ($clean === '') {
                continue;
            }
            $key = mb_strtolower($clean, 'UTF-8');
            if (!isset($seriesSet[$key])) {
                $seriesSet[$key] = $clean;
            }
        }

        $all = array_values($seriesSet);
        natcasesort($all);
        return array_values($all);
    }

    /**
     * Retorna totes les ubicacions/prestatges únics utilitzats a l'inventari de casa.
     *
     * @return array<int, string>
     */
    public function allUsedShelfLocations(): array
    {
        $stmt = $this->pdo->query(
            "SELECT DISTINCT shelf_location FROM books WHERE deleted_at IS NULL AND shelf_location IS NOT NULL AND TRIM(shelf_location) != ''"
        );

        $locSet = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $raw) {
            $clean = trim((string) $raw);
            if ($clean === '') {
                continue;
            }
            $key = mb_strtolower($clean, 'UTF-8');
            if (!isset($locSet[$key])) {
                $locSet[$key] = $clean;
            }
        }

        $all = array_values($locSet);
        natcasesort($all);
        return array_values($all);
    }

    /**
     * Marca en bloc diversos llibres actius com a "A casa" (`is_owned = 1`), amb ubicació opcional.
     *
     * @param array<int, int> $ids
     */
    public function markOwnedBulk(array $ids, ?string $shelfLocation = null): int
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn(int $id): bool => $id > 0
        )));

        if (empty($cleanIds)) {
            return 0;
        }

        $cleanIds = array_slice($cleanIds, 0, 500);
        $locTrimmed = trim((string) ($shelfLocation ?? ''));
        $locVal = $locTrimmed !== '' ? mb_substr($locTrimmed, 0, 120, 'UTF-8') : null;

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $params = [];

        if ($locVal !== null) {
            $sql = "UPDATE books
                    SET is_owned = 1,
                        borrowed_from = NULL,
                        shelf_location = CASE WHEN shelf_location IS NULL OR TRIM(shelf_location) = '' THEN ? ELSE shelf_location END,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id IN ({$placeholders}) AND deleted_at IS NULL";
            $params = array_merge([$locVal], $cleanIds);
        } else {
            $sql = "UPDATE books
                    SET is_owned = 1,
                        borrowed_from = NULL,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id IN ({$placeholders}) AND deleted_at IS NULL";
            $params = $cleanIds;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $updated = $stmt->rowCount();

        if ($updated > 0) {
            $this->triggerDailyBackupSafely();
        }

        return $updated;
    }

    /**
     * Cerca possibles duplicats (per ISBN o per títol/autor normalitzats) entre tots els llibres (inclosos els de la paperera).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findPossibleDuplicates(?string $isbn, ?string $title, ?string $author = null, ?int $excludeId = null): array
    {
        $cleanIsbn = preg_replace('/[^0-9Xx]/', '', trim((string) ($isbn ?? ''))) ?? '';
        $normTitle = $this->normalizeSearchString((string) ($title ?? ''));
        $normAuthor = $this->normalizeSearchString((string) ($author ?? ''));

        if (strlen($cleanIsbn) < 10 && mb_strlen($normTitle, 'UTF-8') < 3) {
            return [];
        }

        $stmt = $this->pdo->query(
            'SELECT id, title, author, isbn, status, is_owned, shelf_location, deleted_at FROM books ORDER BY deleted_at IS NOT NULL ASC, updated_at DESC'
        );
        $rows = $stmt->fetchAll();

        $matches = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            if ($excludeId !== null && $id === $excludeId) {
                continue;
            }

            $reason = null;
            $rowIsbn = preg_replace('/[^0-9Xx]/', '', trim((string) ($row['isbn'] ?? ''))) ?? '';
            if (strlen($cleanIsbn) >= 10 && $rowIsbn !== '' && strcasecmp($cleanIsbn, $rowIsbn) === 0) {
                $reason = 'Mateix ISBN';
            }

            if ($reason === null && mb_strlen($normTitle, 'UTF-8') >= 3) {
                $rowTitle = $this->normalizeSearchString((string) $row['title']);
                $rowAuthor = $this->normalizeSearchString((string) $row['author']);

                if ($rowTitle === $normTitle) {
                    $reason = ($normAuthor !== '' && $rowAuthor === $normAuthor)
                        ? 'Mateix títol i autor'
                        : 'Mateix títol';
                } elseif (
                    $normAuthor !== ''
                    && mb_strlen($normTitle, 'UTF-8') >= 5
                    && (str_contains($rowTitle, $normTitle) || str_contains($normTitle, $rowTitle))
                    && (str_contains($rowAuthor, $normAuthor) || str_contains($normAuthor, $rowAuthor))
                ) {
                    $reason = 'Títol i autor molt similars';
                }
            }

            if ($reason === null) {
                continue;
            }

            $status = (string) ($row['status'] ?? 'PER_LLEGIR');
            $matches[] = [
                'id'             => $id,
                'title'          => (string) $row['title'],
                'author'         => (string) $row['author'],
                'status'         => $status,
                'status_label'   => BOOK_STATUSES[$status]['label'] ?? $status,
                'is_owned'       => !empty($row['is_owned']),
                'shelf_location' => $row['shelf_location'] !== null ? (string) $row['shelf_location'] : null,
                'is_trashed'     => $row['deleted_at'] !== null,
                'match_reason'   => $reason,
            ];

            if (count($matches) >= 5) {
                break;
            }
        }

        return $matches;
    }

    /**
     * Cerca global unificada (llibres, sagues, cites i ubicacions de casa) insensible a accents.
     *
     * @return array{books: array<int, array<string, mixed>>, series: array<int, array<string, mixed>>, quotes: array<int, array<string, mixed>>, locations: array<int, array<string, mixed>>}
     */
    public function globalSearch(string $query): array
    {
        $normQ = $this->normalizeSearchString($query);
        if (mb_strlen($normQ, 'UTF-8') < 2) {
            return ['books' => [], 'series' => [], 'quotes' => [], 'locations' => []];
        }

        $allBooks = $this->all();
        $booksMatches = [];
        $seriesMap = [];
        $locationsMap = [];

        foreach ($allBooks as $book) {
            $title = (string) $book['title'];
            $author = (string) $book['author'];
            $isbn = (string) ($book['isbn'] ?? '');
            $seriesName = trim((string) ($book['series_name'] ?? ''));
            $genres = (string) ($book['genres'] ?? '');
            $shelfLoc = trim((string) ($book['shelf_location'] ?? ''));
            $lentTo = trim((string) ($book['lent_to'] ?? ''));
            $borrowedFrom = trim((string) ($book['borrowed_from'] ?? ''));

            $haystack = $this->normalizeSearchString(
                implode(' ', [$title, $author, $isbn, $seriesName, $genres, $shelfLoc, $lentTo, $borrowedFrom])
            );

            if (str_contains($haystack, $normQ) && count($booksMatches) < 8) {
                $status = (string) ($book['status'] ?? 'PER_LLEGIR');
                $booksMatches[] = [
                    'id'             => (int) $book['id'],
                    'title'          => $title,
                    'author'         => $author,
                    'cover_url'      => $book['cover_url'],
                    'status'         => $status,
                    'status_label'   => BOOK_STATUSES[$status]['label'] ?? $status,
                    'series_label'   => formatSeriesLabel($seriesName, $book['series_number']),
                    'is_owned'       => !empty($book['is_owned']),
                    'shelf_location' => $shelfLoc !== '' ? $shelfLoc : null,
                    'lent_to'        => $lentTo !== '' ? $lentTo : null,
                    'borrowed_from'  => $borrowedFrom !== '' ? $borrowedFrom : null,
                ];
            }

            if ($seriesName !== '') {
                $sKey = mb_strtolower($seriesName, 'UTF-8');
                if (!isset($seriesMap[$sKey])) {
                    $seriesMap[$sKey] = ['name' => $seriesName, 'count' => 0];
                }
                $seriesMap[$sKey]['count']++;
            }

            if (!empty($book['is_owned']) && $shelfLoc !== '') {
                $lKey = mb_strtolower($shelfLoc, 'UTF-8');
                if (!isset($locationsMap[$lKey])) {
                    $locationsMap[$lKey] = ['name' => $shelfLoc, 'count' => 0];
                }
                $locationsMap[$lKey]['count']++;
            }
        }

        $seriesMatches = [];
        foreach ($seriesMap as $item) {
            if (str_contains($this->normalizeSearchString($item['name']), $normQ)) {
                $seriesMatches[] = $item;
                if (count($seriesMatches) >= 4) {
                    break;
                }
            }
        }

        $locationMatches = [];
        foreach ($locationsMap as $item) {
            if (str_contains($this->normalizeSearchString($item['name']), $normQ)) {
                $locationMatches[] = $item;
                if (count($locationMatches) >= 4) {
                    break;
                }
            }
        }

        $quoteModel = new Quote($this->pdo);
        $quoteMatches = [];
        foreach ($quoteModel->allWithBooks() as $q) {
            $qHay = $this->normalizeSearchString($q['text'] . ' ' . $q['book_title'] . ' ' . $q['book_author']);
            if (str_contains($qHay, $normQ)) {
                $quoteMatches[] = [
                    'id'          => (int) $q['id'],
                    'book_id'     => (int) $q['book_id'],
                    'book_title'  => (string) $q['book_title'],
                    'book_author' => (string) $q['book_author'],
                    'text'        => mb_substr((string) $q['text'], 0, 160, 'UTF-8'),
                    'page'        => $q['page'],
                ];
                if (count($quoteMatches) >= 5) {
                    break;
                }
            }
        }

        return [
            'books'     => $booksMatches,
            'series'    => $seriesMatches,
            'quotes'    => $quoteMatches,
            'locations' => $locationMatches,
        ];
    }

    /**
     * Retorna els llibres candidats per a la ruleta "Què llegeixo ara?" segons els filtres triats.
     * Exclou automàticament volums d'una saga si hi ha un volum anterior no llegit (o si és > #1 sense cap anterior llegit).
     *
     * @param array{pool?: string, genre?: string, length?: string} $filters
     * @return array{
     *     candidates: array<int, array<string, mixed>>,
     *     available_genres: array<int, string>,
     *     skipped_series_count: int
     * }
     */
    public function findRouletteCandidates(array $filters = []): array
    {
        $pool = (string) ($filters['pool'] ?? 'to_read');
        $genreFilter = mb_strtolower(trim((string) ($filters['genre'] ?? '')), 'UTF-8');
        $lengthFilter = (string) ($filters['length'] ?? '');

        $allBooks = $this->all();

        // Índex de volums i comptadors per saga (case-insensitive UTF-8)
        $seriesIndex = [];
        $seriesStats = [];
        foreach ($allBooks as $book) {
            $sName = trim((string) ($book['series_name'] ?? ''));
            if ($sName === '') {
                continue;
            }
            $sKey = mb_strtolower($sName, 'UTF-8');
            $bStatus = (string) ($book['status'] ?? 'PER_LLEGIR');
            if (!isset($seriesStats[$sKey])) {
                $seriesStats[$sKey] = ['read' => 0, 'reading' => 0, 'total' => 0];
            }
            $seriesStats[$sKey]['total']++;
            if ($bStatus === 'LLEGIT') {
                $seriesStats[$sKey]['read']++;
            } elseif ($bStatus === 'LLEGINT') {
                $seriesStats[$sKey]['reading']++;
            }

            $sNum = $book['series_number'] ?? null;
            if ($sNum !== null) {
                $seriesIndex[$sKey][] = [
                    'number' => (float) $sNum,
                    'status' => $bStatus,
                ];
            }
        }

        $poolBooks = [];
        $genresSet = [];

        foreach ($allBooks as $book) {
            $status = (string) ($book['status'] ?? 'PER_LLEGIR');
            $isOwned = !empty($book['is_owned']);
            $sName = trim((string) ($book['series_name'] ?? ''));
            $sKey = $sName !== '' ? mb_strtolower($sName, 'UTF-8') : '';
            $sStat = $sKey !== '' ? ($seriesStats[$sKey] ?? ['read' => 0, 'reading' => 0, 'total' => 0]) : ['read' => 0, 'reading' => 0, 'total' => 0];
            $isSeriesStarted = $sKey !== '' && ($sStat['read'] > 0 || $sStat['reading'] > 0);

            $inPool = match ($pool) {
                'owned_unread'    => $isOwned && $status === 'PER_LLEGIR',
                'with_wishlist'   => in_array($status, ['PER_LLEGIR', 'DESITJAT'], true),
                'continue_series' => $status === 'PER_LLEGIR' && $isSeriesStarted,
                default           => $status === 'PER_LLEGIR',
            };

            if (!$inPool) {
                continue;
            }

            $isSeriesBlocked = $this->isBlockedByUnreadSeriesPredecessor($book, $seriesIndex);
            $book['_series_blocked'] = $isSeriesBlocked;
            $book['_series_started'] = $isSeriesStarted;
            $book['_series_read_count'] = $sStat['read'];
            $book['_series_total_count'] = $sStat['total'];
            $poolBooks[] = $book;

            if (!$isSeriesBlocked) {
                foreach (parseGenres((string) ($book['genres'] ?? '')) as $g) {
                    $gKey = mb_strtolower($g, 'UTF-8');
                    if (!isset($genresSet[$gKey])) {
                        $genresSet[$gKey] = $g;
                    }
                }
            }
        }

        $candidates = [];
        $skippedSeriesCount = 0;

        foreach ($poolBooks as $book) {
            if ($genreFilter !== '') {
                $bookGenres = array_map(
                    static fn(string $g): string => mb_strtolower($g, 'UTF-8'),
                    parseGenres((string) ($book['genres'] ?? ''))
                );
                if (!in_array($genreFilter, $bookGenres, true)) {
                    continue;
                }
            }

            $pages = $book['page_count'] !== null ? (int) $book['page_count'] : null;
            if ($lengthFilter === 'short' && ($pages === null || $pages >= 250)) {
                continue;
            }
            if ($lengthFilter === 'medium' && ($pages === null || $pages < 250 || $pages > 450)) {
                continue;
            }
            if ($lengthFilter === 'long' && ($pages === null || $pages <= 450)) {
                continue;
            }

            if (!empty($book['_series_blocked'])) {
                $skippedSeriesCount++;
                continue;
            }

            $status = (string) ($book['status'] ?? 'PER_LLEGIR');
            $candidates[] = [
                'id'                 => (int) $book['id'],
                'title'              => (string) $book['title'],
                'author'             => (string) $book['author'],
                'cover_url'          => $book['cover_url'],
                'status'             => $status,
                'status_label'       => BOOK_STATUSES[$status]['label'] ?? $status,
                'format_label'       => BOOK_FORMATS[(string) ($book['format'] ?? 'PAPER')] ?? 'Paper',
                'page_count'         => $pages,
                'genres'             => parseGenres((string) ($book['genres'] ?? '')),
                'series_label'       => formatSeriesLabel($book['series_name'] ?? null, $book['series_number'] ?? null),
                'series_started'     => !empty($book['_series_started']),
                'series_read_count'  => (int) ($book['_series_read_count'] ?? 0),
                'series_total_count' => (int) ($book['_series_total_count'] ?? 0),
                'is_owned'           => !empty($book['is_owned']),
                'shelf_location'     => $book['shelf_location'],
            ];
        }

        $availableGenres = array_values($genresSet);
        natcasesort($availableGenres);

        return [
            'candidates'           => $candidates,
            'available_genres'     => array_values($availableGenres),
            'skipped_series_count' => $skippedSeriesCount,
        ];
    }

    /**
     * Comprova si un volum d'una saga queda bloquejat a la ruleta perquè té algun volum anterior
     * pendent de llegir (o perquè és un volum > #1 sense cap volum anterior llegit a la biblioteca).
     *
     * @param array<string, mixed> $book
     * @param array<string, array<int, array{number: float, status: string}>> $seriesIndex
     */
    private function isBlockedByUnreadSeriesPredecessor(array $book, array $seriesIndex): bool
    {
        $seriesName = trim((string) ($book['series_name'] ?? ''));
        $seriesNumber = $book['series_number'] ?? null;
        if ($seriesName === '' || $seriesNumber === null) {
            return false;
        }

        $num = (float) $seriesNumber;
        $seriesKey = mb_strtolower($seriesName, 'UTF-8');
        $entries = $seriesIndex[$seriesKey] ?? [];

        $hasReadPredecessor = false;
        foreach ($entries as $entry) {
            if ($entry['number'] < $num - 0.0001) {
                if ($entry['status'] !== 'LLEGIT') {
                    return true;
                }
                $hasReadPredecessor = true;
            }
        }

        return $num > 1.0 + 0.0001 && !$hasReadPredecessor;
    }

    /**
     * Detecta les sagues començades (amb almenys 1 volum llegit o llegint) que encara tenen
     * volums pendents o en curs, indicant exactament per quin volum continuar.
     *
     * @param array<int, array<string, mixed>> $books
     * @return array<int, array<string, mixed>>
     */
    public function computeInProgressSeries(array $books): array
    {
        $grouped = [];
        foreach ($books as $book) {
            $sName = trim((string) ($book['series_name'] ?? ''));
            if ($sName === '') {
                continue;
            }
            $sKey = mb_strtolower($sName, 'UTF-8');
            if (!isset($grouped[$sKey])) {
                $grouped[$sKey] = [
                    'name'  => $sName,
                    'books' => [],
                ];
            }
            $grouped[$sKey]['books'][] = $book;
        }

        $inProgress = [];
        foreach ($grouped as $group) {
            $items = $group['books'];
            usort($items, static function (array $a, array $b): int {
                $aHasNum = $a['series_number'] !== null ? 0 : 1;
                $bHasNum = $b['series_number'] !== null ? 0 : 1;
                if ($aHasNum !== $bHasNum) {
                    return $aHasNum <=> $bHasNum;
                }
                if ($aHasNum === 0 && (float) $a['series_number'] !== (float) $b['series_number']) {
                    return (float) $a['series_number'] <=> (float) $b['series_number'];
                }
                $aYear = $a['published_year'] ?? 99999;
                $bYear = $b['published_year'] ?? 99999;
                if ($aYear !== $bYear) {
                    return $aYear <=> $bYear;
                }
                return ((int) $a['id']) <=> ((int) $b['id']);
            });

            $summary = $this->summarizeSeries($items);
            if (!$summary['is_started']) {
                continue;
            }

            $targetBook = $summary['reading_book'] ?? $summary['next_book'];
            if ($targetBook === null) {
                continue;
            }

            $inProgress[] = [
                'series_name'      => $group['name'],
                'read_count'       => $summary['read_count'],
                'total_count'      => $summary['total_count'],
                'progress_percent' => $summary['progress_percent'],
                'mode'             => $summary['reading_book'] !== null ? 'reading' : 'next',
                'target_book'      => $targetBook,
                'next_after_book'  => $summary['reading_book'] !== null ? $summary['next_book'] : null,
            ];
        }

        usort($inProgress, static function (array $a, array $b): int {
            $aMode = $a['mode'] === 'reading' ? 0 : 1;
            $bMode = $b['mode'] === 'reading' ? 0 : 1;
            if ($aMode !== $bMode) {
                return $aMode <=> $bMode;
            }
            if ($b['read_count'] !== $a['read_count']) {
                return $b['read_count'] <=> $a['read_count'];
            }
            return strcasecmp((string) $a['series_name'], (string) $b['series_name']);
        });

        return $inProgress;
    }

    /**
     * Resumeix l'estat d'una saga ordenada per volums: quants llegits, si està començada/completada,
     * el volum en lectura actual i el següent volum recomanat per continuar.
     *
     * @param array<int, array<string, mixed>> $orderedSeriesBooks
     * @return array<string, mixed>
     */
    public function summarizeSeries(array $orderedSeriesBooks): array
    {
        $totalCount = count($orderedSeriesBooks);
        $readCount = 0;
        $readingBook = null;
        $nextToRead = null;
        $nextWishlist = null;

        foreach ($orderedSeriesBooks as $sb) {
            $st = (string) ($sb['status'] ?? 'PER_LLEGIR');
            if ($st === 'LLEGIT') {
                $readCount++;
            } elseif ($st === 'LLEGINT' && $readingBook === null) {
                $readingBook = $sb;
            } elseif ($st === 'PER_LLEGIR' && $nextToRead === null) {
                $nextToRead = $sb;
            } elseif ($st === 'DESITJAT' && $nextWishlist === null) {
                $nextWishlist = $sb;
            }
        }

        $nextBook = $nextToRead ?? $nextWishlist;
        $isStarted = ($readCount > 0 || $readingBook !== null);
        $isCompleted = ($totalCount > 0 && $readCount === $totalCount);
        $progressPercent = $totalCount > 0 ? (int) round(($readCount / $totalCount) * 100) : 0;

        return [
            'total_count'      => $totalCount,
            'read_count'       => $readCount,
            'progress_percent' => $progressPercent,
            'is_started'       => $isStarted,
            'is_completed'     => $isCompleted,
            'reading_book'     => $readingBook,
            'next_book'        => $nextBook,
            'reading_book_id'  => $readingBook !== null ? (int) $readingBook['id'] : null,
            'next_book_id'     => $nextBook !== null ? (int) $nextBook['id'] : null,
        ];
    }

    /**
     * Normalitza una cadena per a comparacions insensibles a majúscules, accents i puntuació.
     */
    private function normalizeSearchString(string $value): string
    {
        $lower = mb_strtolower(trim($value), 'UTF-8');
        $map = [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n', '·' => '',
        ];
        $noAccents = strtr($lower, $map);
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $noAccents) ?? $noAccents;
        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    /**
     * Arxiva la lectura actual a `reading_sessions` i inicia una nova rerelectura (`LLEGINT`, data d'inici = avui).
     *
     * @return array{book: array<string, mixed>, session: array<string, mixed>}|null
     */
    public function startReread(int $bookId): ?array
    {
        $existing = $this->find($bookId);
        if ($existing === null) {
            return null;
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO reading_sessions (book_id, start_date, end_date, rating, notes)
                VALUES (:book_id, :start_date, :end_date, :rating, :notes)
            ");
            $stmt->execute([
                ':book_id'    => $bookId,
                ':start_date' => $existing['start_date'],
                ':end_date'   => $existing['end_date'],
                ':rating'     => $existing['rating'],
                ':notes'      => '',
            ]);
            $sessionId = (int) $this->pdo->lastInsertId();

            $today = date('Y-m-d');
            $upd = $this->pdo->prepare("
                UPDATE books SET
                    status = 'LLEGINT',
                    start_date = :today,
                    end_date = NULL,
                    current_page = NULL,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND deleted_at IS NULL
            ");
            $upd->execute([
                ':today' => $today,
                ':id'    => $bookId,
            ]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $this->triggerDailyBackupSafely();
        $sessionModel = new ReadingSession($this->pdo);

        return [
            'book'    => $this->find($bookId) ?? $existing,
            'session' => $sessionModel->find($sessionId) ?? [],
        ];
    }

    /**
     * Retorna tots els llibres actius que pertanyen a una mateixa saga, ordenats per número de volum.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findBySeries(string $seriesName): array
    {
        $clean = trim($seriesName);
        if ($clean === '') {
            return [];
        }

        $stmt = $this->pdo->prepare(
            "SELECT * FROM books
             WHERE deleted_at IS NULL AND LOWER(TRIM(series_name)) = LOWER(:series_name)
             ORDER BY CASE WHEN series_number IS NULL THEN 1 ELSE 0 END ASC, series_number ASC, published_year ASC, title ASC"
        );
        $stmt->execute([':series_name' => $clean]);

        return array_map([$this, 'formatRow'], $stmt->fetchAll());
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
        $seriesSet = [];

        $booksById = [];
        foreach ($books as $book) {
            $booksById[(int) $book['id']] = $book;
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
                    : (!empty($book['start_date']) ? (string) $book['start_date'] : '');
                if ($refDate !== '' && (int) substr($refDate, 0, 4) === $currentYear) {
                    $readThisYear++;
                }
            }

            foreach (parseGenres((string) ($book['genres'] ?? '')) as $genre) {
                $genreSet[mb_strtolower($genre, 'UTF-8')] = $genre;
            }

            $series = trim((string) ($book['series_name'] ?? ''));
            if ($series !== '') {
                $sKey = mb_strtolower($series, 'UTF-8');
                if (!isset($seriesSet[$sKey])) {
                    $seriesSet[$sKey] = $series;
                }
            }
        }

        $allGenres = array_values($genreSet);
        natcasesort($allGenres);

        $allSeries = array_values($seriesSet);
        natcasesort($allSeries);

        // També sumem rerelectures arxivades amb `end_date` dins l'any actual i pàgines totals
        try {
            $sessionModel = new ReadingSession($this->pdo);
            foreach ($sessionModel->allForActiveBooks() as $session) {
                $parentBook = $booksById[(int) $session['book_id']] ?? null;
                if ($parentBook === null) {
                    continue;
                }
                $pages = (int) ($parentBook['page_count'] ?? 0);
                if ($pages > 0) {
                    $totalPagesRead += $pages;
                }
                $sDate = !empty($session['end_date'])
                    ? (string) $session['end_date']
                    : (!empty($session['start_date']) ? (string) $session['start_date'] : '');
                if ($sDate !== '' && (int) substr($sDate, 0, 4) === $currentYear) {
                    $readThisYear++;
                }
            }
        } catch (\Throwable) {
            // Si la taula encara no existeix en entorns antics, no bloquegem la càrrega
        }

        return [
            'current_year'      => $currentYear,
            'read_this_year'    => $readThisYear,
            'total_pages_read'  => $totalPagesRead,
            'currently_reading' => $currentlyReading,
            'total_books'       => count($books),
            'counts_by_status'  => $countsByStatus,
            'all_genres'        => array_values($allGenres),
            'all_series'        => array_values($allSeries),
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

        $seriesNameRaw = trim((string) ($input['series_name'] ?? ''));
        $seriesName = $seriesNameRaw !== '' ? mb_substr($seriesNameRaw, 0, 160, 'UTF-8') : null;

        $seriesNumber = null;
        if ($seriesName !== null && isset($input['series_number']) && $input['series_number'] !== '') {
            $rawNum = str_replace(',', '.', trim((string) $input['series_number']));
            if (is_numeric($rawNum)) {
                $numVal = (float) $rawNum;
                if ($numVal > 0 && $numVal <= 999) {
                    $seriesNumber = round($numVal, 2);
                }
            }
        }

        $startDate = sanitizeDate(isset($input['start_date']) ? (string) $input['start_date'] : null);
        $endDate = sanitizeDate(isset($input['end_date']) ? (string) $input['end_date'] : null);
        if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
            throw new InvalidArgumentException("La data de finalització no pot ser anterior a la data d'inici.");
        }

        $isOwned = !empty($input['is_owned']) && $input['is_owned'] !== '0' && $input['is_owned'] !== 'false';
        $shelfLocRaw = trim((string) ($input['shelf_location'] ?? ''));
        $shelfLocation = $isOwned && $shelfLocRaw !== '' ? mb_substr($shelfLocRaw, 0, 120, 'UTF-8') : null;
        $lentToRaw = trim((string) ($input['lent_to'] ?? ''));
        $lentTo = $isOwned && $lentToRaw !== '' ? mb_substr($lentToRaw, 0, 120, 'UTF-8') : null;
        $borrowedFromRaw = trim((string) ($input['borrowed_from'] ?? ''));
        $borrowedFrom = !$isOwned && $borrowedFromRaw !== '' ? mb_substr($borrowedFromRaw, 0, 120, 'UTF-8') : null;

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
            'series_name'    => $seriesName,
            'series_number'  => $seriesNumber,
            'is_owned'       => $isOwned,
            'shelf_location' => $shelfLocation,
            'lent_to'        => $lentTo,
            'borrowed_from'  => $borrowedFrom,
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
            'series_name'    => isset($row['series_name']) && $row['series_name'] !== null ? (string) $row['series_name'] : null,
            'series_number'  => isset($row['series_number']) && $row['series_number'] !== null ? (float) $row['series_number'] : null,
            'is_owned'       => !empty($row['is_owned']),
            'shelf_location' => isset($row['shelf_location']) && $row['shelf_location'] !== null ? (string) $row['shelf_location'] : null,
            'lent_to'        => isset($row['lent_to']) && $row['lent_to'] !== null ? (string) $row['lent_to'] : null,
            'borrowed_from'  => isset($row['borrowed_from']) && $row['borrowed_from'] !== null ? (string) $row['borrowed_from'] : null,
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
