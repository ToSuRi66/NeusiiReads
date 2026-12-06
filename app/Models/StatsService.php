<?php
/**
 * Servei `StatsService`: calcula estadístiques ampliades i el Recap (anual, mensual o històric).
 *
 * Agrupa totes les mètriques de lectura en local des de SQLite:
 * - KPIs (llibres llegits, pàgines, nota mitjana, ritme en dies/llibre, més llarg i més curt).
 * - Evolució mensual (per any) o anual (històric) de llibres i pàgines.
 * - Top gèneres, top autors, distribució de puntuacions i formats de lectura.
 * - Bloc Recap estil *Wrapped* (podi dels millors llibres, collage de portades, cita destacada).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class StatsService
{
    public const MONTHS_SHORT = [
        1  => 'Gen',
        2  => 'Feb',
        3  => 'Mar',
        4  => 'Abr',
        5  => 'Mai',
        6  => 'Jun',
        7  => 'Jul',
        8  => 'Ago',
        9  => 'Set',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Des',
    ];

    public const MONTHS_FULL = [
        1  => 'Gener',
        2  => 'Febrer',
        3  => 'Març',
        4  => 'Abril',
        5  => 'Maig',
        6  => 'Juny',
        7  => 'Juliol',
        8  => 'Agost',
        9  => 'Setembre',
        10 => 'Octubre',
        11 => 'Novembre',
        12 => 'Desembre',
    ];

    private const MONTHS_PREP = [
        1  => 'de gener',
        2  => 'de febrer',
        3  => 'de març',
        4  => "d'abril",
        5  => 'de maig',
        6  => 'de juny',
        7  => 'de juliol',
        8  => "d'agost",
        9  => 'de setembre',
        10 => "d'octubre",
        11 => 'de novembre',
        12 => 'de desembre',
    ];

    private PDO $pdo;
    private Book $bookModel;
    private ReadingGoal $goalModel;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
        $this->bookModel = new Book($this->pdo);
        $this->goalModel = new ReadingGoal($this->pdo);
    }

    /**
     * Construeix totes les dades per a la vista `/estadistiques`.
     *
     * @param int|string $requestedYear Any enter (ex. 2026) o `'all'` per al resum històric.
     * @param int|null   $requestedMonth Mes opcional `1..12` per al Recap mensual d'un any concret.
     * @return array<string, mixed>
     */
    public function buildDashboard(int|string $requestedYear, ?int $requestedMonth = null): array
    {
        $currentYear = (int) date('Y');
        $allBooks = $this->bookModel->all();

        $readBooksAll = [];
        $booksById = [];
        $yearsSet = [$currentYear => true];
        $librarySummary = [
            'total_books'        => count($allBooks),
            'total_read_all'     => 0,
            'currently_reading'  => 0,
            'to_read'            => 0,
            'wishlist'           => 0,
            'abandoned'          => 0,
            'owned_count'        => 0,
            'lent_count'         => 0,
        ];

        foreach ($allBooks as $book) {
            $booksById[(int) $book['id']] = $book;
            if (!empty($book['is_owned'])) {
                $librarySummary['owned_count']++;
                if (!empty($book['lent_to'])) {
                    $librarySummary['lent_count']++;
                }
            }

            $status = (string) ($book['status'] ?? 'PER_LLEGIR');
            match ($status) {
                'LLEGIT'     => $librarySummary['total_read_all']++,
                'LLEGINT'    => $librarySummary['currently_reading']++,
                'PER_LLEGIR' => $librarySummary['to_read']++,
                'DESITJAT'   => $librarySummary['wishlist']++,
                'ABANDONAT'  => $librarySummary['abandoned']++,
                default      => null,
            };

            if ($status !== 'LLEGIT') {
                continue;
            }

            $ref = $this->extractReadingYearMonth($book);
            $book['_read_year'] = $ref['year'];
            $book['_read_month'] = $ref['month'];
            $book['_read_date'] = $ref['date'];

            if ($ref['year'] !== null && $ref['year'] >= 1900 && $ref['year'] <= 2100) {
                $yearsSet[$ref['year']] = true;
            }

            $readBooksAll[] = $book;
        }

        // Incloem també rerelectures arxivades amb data de finalització a les estadístiques anuals/mensuals
        try {
            $sessionModel = new ReadingSession($this->pdo);
            foreach ($sessionModel->allForActiveBooks() as $session) {
                $parent = $booksById[(int) $session['book_id']] ?? null;
                if ($parent === null || empty($session['end_date'])) {
                    continue;
                }
                $virtualBook = $parent;
                $virtualBook['start_date'] = $session['start_date'];
                $virtualBook['end_date'] = $session['end_date'];
                if ($session['rating'] !== null) {
                    $virtualBook['rating'] = $session['rating'];
                }
                $ref = $this->extractReadingYearMonth($virtualBook);
                $virtualBook['_read_year'] = $ref['year'];
                $virtualBook['_read_month'] = $ref['month'];
                $virtualBook['_read_date'] = $ref['date'];

                if ($ref['year'] !== null && $ref['year'] >= 1900 && $ref['year'] <= 2100) {
                    $yearsSet[$ref['year']] = true;
                }
                $readBooksAll[] = $virtualBook;
                $librarySummary['total_read_all']++;
            }
        } catch (Throwable) {
            // Compatibilitat segura
        }

        $availableYears = array_keys($yearsSet);
        rsort($availableYears);

        // Normalitzem selecció d'any i mes
        $isAllTime = ($requestedYear === 'all');
        $selectedYear = $isAllTime ? 'all' : (int) $requestedYear;
        if (!$isAllTime && ($selectedYear < 1900 || $selectedYear > 2100)) {
            $selectedYear = $currentYear;
        }

        $selectedMonth = null;
        if (!$isAllTime && $requestedMonth !== null && $requestedMonth >= 1 && $requestedMonth <= 12) {
            $selectedMonth = $requestedMonth;
        }

        // Filtrem llibres llegits de l'any seleccionat (per al gràfic mensual i el repte anual)
        $yearBooks = $isAllTime
            ? $readBooksAll
            : array_values(array_filter(
                $readBooksAll,
                static fn(array $b): bool => $b['_read_year'] === $selectedYear
            ));

        // Filtrem llibres llegits del període actiu (any complet, mes concret o històric)
        $periodBooks = ($selectedMonth !== null)
            ? array_values(array_filter(
                $yearBooks,
                static fn(array $b): bool => $b['_read_month'] === $selectedMonth
            ))
            : $yearBooks;

        // Càlcul de KPIs del període
        $booksReadCount = count($periodBooks);
        $totalPages = 0;
        $ratingSum = 0.0;
        $ratedCount = 0;
        $daysSum = 0;
        $timedBooksCount = 0;
        $longestBook = null;
        $shortestBook = null;

        $genreCounts = [];
        $authorStats = [];
        $formatCounts = [
            'PAPER'       => 0,
            'EBOOK'       => 0,
            'AUDIOLLIBRE' => 0,
        ];
        $ratingBuckets = [
            '5'     => ['label' => '5 ★', 'count' => 0],
            '4.5'   => ['label' => '4,5 ★', 'count' => 0],
            '4'     => ['label' => '4 ★', 'count' => 0],
            '3.5'   => ['label' => '3,5 ★', 'count' => 0],
            '3'     => ['label' => '3 ★', 'count' => 0],
            '<=2.5' => ['label' => '≤ 2,5 ★', 'count' => 0],
        ];

        foreach ($periodBooks as $book) {
            $pages = (int) ($book['page_count'] ?? 0);
            if ($pages > 0) {
                $totalPages += $pages;
                if ($longestBook === null || $pages > (int) $longestBook['page_count']) {
                    $longestBook = $this->slimBook($book);
                }
                if ($shortestBook === null || $pages < (int) $shortestBook['page_count']) {
                    $shortestBook = $this->slimBook($book);
                }
            }

            if ($book['rating'] !== null) {
                $rating = (float) $book['rating'];
                $ratingSum += $rating;
                $ratedCount++;

                if ($rating >= 5.0) {
                    $ratingBuckets['5']['count']++;
                } elseif ($rating >= 4.5) {
                    $ratingBuckets['4.5']['count']++;
                } elseif ($rating >= 4.0) {
                    $ratingBuckets['4']['count']++;
                } elseif ($rating >= 3.5) {
                    $ratingBuckets['3.5']['count']++;
                } elseif ($rating >= 3.0) {
                    $ratingBuckets['3']['count']++;
                } else {
                    $ratingBuckets['<=2.5']['count']++;
                }
            }

            $days = $this->computeReadingDays($book['start_date'] ?? null, $book['end_date'] ?? null);
            if ($days !== null) {
                $daysSum += $days;
                $timedBooksCount++;
            }

            $format = (string) ($book['format'] ?? 'PAPER');
            if (!isset($formatCounts[$format])) {
                $formatCounts[$format] = 0;
            }
            $formatCounts[$format]++;

            foreach (parseGenres((string) ($book['genres'] ?? '')) as $genre) {
                $gKey = mb_strtolower($genre, 'UTF-8');
                if (!isset($genreCounts[$gKey])) {
                    $genreCounts[$gKey] = ['name' => $genre, 'count' => 0];
                }
                $genreCounts[$gKey]['count']++;
            }

            $author = trim((string) ($book['author'] ?? ''));
            if ($author !== '') {
                $aKey = mb_strtolower($author, 'UTF-8');
                if (!isset($authorStats[$aKey])) {
                    $authorStats[$aKey] = [
                        'name'        => $author,
                        'count'       => 0,
                        'pages'       => 0,
                        'rating_sum'  => 0.0,
                        'rated_count' => 0,
                    ];
                }
                $authorStats[$aKey]['count']++;
                if ($pages > 0) {
                    $authorStats[$aKey]['pages'] += $pages;
                }
                if ($book['rating'] !== null) {
                    $authorStats[$aKey]['rating_sum'] += (float) $book['rating'];
                    $authorStats[$aKey]['rated_count']++;
                }
            }
        }

        // Si només hi ha un llibre amb pàgines, no dupliquem "més curt" com si fos diferent
        if ($longestBook !== null && $shortestBook !== null && $longestBook['id'] === $shortestBook['id']) {
            $shortestBook = null;
        }

        $avgRating = $ratedCount > 0 ? round($ratingSum / $ratedCount, 1) : null;
        $avgDaysPerBook = $timedBooksCount > 0 ? round($daysSum / $timedBooksCount, 1) : null;

        // Ordenem gèneres (top 8)
        usort($genreCounts, static function (array $a, array $b): int {
            if ($b['count'] !== $a['count']) {
                return $b['count'] <=> $a['count'];
            }
            return strcasecmp($a['name'], $b['name']);
        });
        $topGenres = [];
        $maxGenreCount = !empty($genreCounts) ? $genreCounts[0]['count'] : 0;
        foreach (array_slice($genreCounts, 0, 8) as $item) {
            $topGenres[] = [
                'name'       => $item['name'],
                'count'      => $item['count'],
                'percentage' => $booksReadCount > 0 ? (int) round(($item['count'] / $booksReadCount) * 100) : 0,
                'bar_width'  => $maxGenreCount > 0 ? (int) round(($item['count'] / $maxGenreCount) * 100) : 0,
            ];
        }

        // Ordenem autors (top 6)
        usort($authorStats, static function (array $a, array $b): int {
            if ($b['count'] !== $a['count']) {
                return $b['count'] <=> $a['count'];
            }
            if ($b['pages'] !== $a['pages']) {
                return $b['pages'] <=> $a['pages'];
            }
            return strcasecmp($a['name'], $b['name']);
        });
        $topAuthors = [];
        foreach (array_slice($authorStats, 0, 6) as $item) {
            $topAuthors[] = [
                'name'       => $item['name'],
                'count'      => $item['count'],
                'pages'      => $item['pages'],
                'avg_rating' => $item['rated_count'] > 0
                    ? round($item['rating_sum'] / $item['rated_count'], 1)
                    : null,
            ];
        }

        // Percentatges de distribució de puntuacions
        $maxRatingBucket = 0;
        foreach ($ratingBuckets as $bucket) {
            if ($bucket['count'] > $maxRatingBucket) {
                $maxRatingBucket = $bucket['count'];
            }
        }
        $ratingDistribution = [];
        foreach ($ratingBuckets as $key => $bucket) {
            $ratingDistribution[] = [
                'key'        => $key,
                'label'      => $bucket['label'],
                'count'      => $bucket['count'],
                'percentage' => $ratedCount > 0 ? (int) round(($bucket['count'] / $ratedCount) * 100) : 0,
                'bar_width'  => $maxRatingBucket > 0 ? (int) round(($bucket['count'] / $maxRatingBucket) * 100) : 0,
            ];
        }

        // Formats de lectura
        $formatsBreakdown = [];
        foreach (BOOK_FORMATS as $code => $label) {
            $cnt = $formatCounts[$code] ?? 0;
            $formatsBreakdown[] = [
                'code'       => $code,
                'label'      => $label,
                'count'      => $cnt,
                'percentage' => $booksReadCount > 0 ? (int) round(($cnt / $booksReadCount) * 100) : 0,
            ];
        }

        // Evolució mensual (si any concret) o anual (si històric)
        $monthlySeries = [];
        $yearlySeries = [];
        $bestMonth = null;
        $maxChartBooks = 0;
        $maxChartPages = 0;

        if (!$isAllTime) {
            for ($m = 1; $m <= 12; $m++) {
                $monthlySeries[$m] = [
                    'month' => $m,
                    'short' => self::MONTHS_SHORT[$m],
                    'label' => self::MONTHS_FULL[$m],
                    'books' => 0,
                    'pages' => 0,
                ];
            }

            foreach ($yearBooks as $book) {
                $m = $book['_read_month'];
                if ($m !== null && isset($monthlySeries[$m])) {
                    $monthlySeries[$m]['books']++;
                    $pages = (int) ($book['page_count'] ?? 0);
                    if ($pages > 0) {
                        $monthlySeries[$m]['pages'] += $pages;
                    }
                }
            }

            foreach ($monthlySeries as $entry) {
                if ($entry['books'] > $maxChartBooks) {
                    $maxChartBooks = $entry['books'];
                }
                if ($entry['pages'] > $maxChartPages) {
                    $maxChartPages = $entry['pages'];
                }
                if ($entry['books'] > 0) {
                    if (
                        $bestMonth === null
                        || $entry['books'] > $bestMonth['books']
                        || ($entry['books'] === $bestMonth['books'] && $entry['pages'] > $bestMonth['pages'])
                    ) {
                        $bestMonth = $entry;
                    }
                }
            }
            $monthlySeries = array_values($monthlySeries);
        } else {
            $byYear = [];
            foreach ($readBooksAll as $book) {
                $y = $book['_read_year'] ?? $currentYear;
                if (!isset($byYear[$y])) {
                    $byYear[$y] = ['year' => $y, 'books' => 0, 'pages' => 0];
                }
                $byYear[$y]['books']++;
                $pages = (int) ($book['page_count'] ?? 0);
                if ($pages > 0) {
                    $byYear[$y]['pages'] += $pages;
                }
            }
            ksort($byYear);
            foreach ($byYear as $entry) {
                if ($entry['books'] > $maxChartBooks) {
                    $maxChartBooks = $entry['books'];
                }
                if ($entry['pages'] > $maxChartPages) {
                    $maxChartPages = $entry['pages'];
                }
            }
            $yearlySeries = array_values($byYear);
        }

        // Cites del període (total + cita destacada per al Recap)
        $quoteSummary = $this->fetchPeriodQuotesSummary($periodBooks);

        // Podi i collage del Recap
        $podiumCandidates = $periodBooks;
        usort($podiumCandidates, static function (array $a, array $b): int {
            $ra = $a['rating'] !== null ? (float) $a['rating'] : -1.0;
            $rb = $b['rating'] !== null ? (float) $b['rating'] : -1.0;
            if ($rb !== $ra) {
                return $rb <=> $ra;
            }
            $pa = (int) ($a['page_count'] ?? 0);
            $pb = (int) ($b['page_count'] ?? 0);
            if ($pb !== $pa) {
                return $pb <=> $pa;
            }
            return strcmp((string) ($b['_read_date'] ?? ''), (string) ($a['_read_date'] ?? ''));
        });
        $podium = array_map([$this, 'slimBook'], array_slice($podiumCandidates, 0, 3));

        // Collage: fins a 12 portades, prioritzant llibres amb imatge de portada si n'hi ha més de 12
        $collageCandidates = $periodBooks;
        usort($collageCandidates, static function (array $a, array $b): int {
            $aHasCover = !empty($a['cover_url']) ? 1 : 0;
            $bHasCover = !empty($b['cover_url']) ? 1 : 0;
            if ($bHasCover !== $aHasCover) {
                return $bHasCover <=> $aHasCover;
            }
            return strcmp((string) ($b['_read_date'] ?? ''), (string) ($a['_read_date'] ?? ''));
        });
        $collage = array_map([$this, 'slimBook'], array_slice($collageCandidates, 0, 12));

        // Títol i subtítol del Recap
        if ($isAllTime) {
            $recapTitle = 'Recap històric';
            $recapSubtitle = 'Tota la teva trajectòria a NeusiiReads';
        } elseif ($selectedMonth !== null) {
            $recapTitle = sprintf('Recap %s de %d', self::MONTHS_PREP[$selectedMonth], $selectedYear);
            $recapSubtitle = 'Resum mensual de lectura';
        } else {
            $recapTitle = sprintf('Recap %d', $selectedYear);
            $recapSubtitle = 'Resum anual de lectura';
        }

        // Repte anual (només quan hi ha un any concret seleccionat)
        $annualGoalTarget = !$isAllTime ? $this->goalModel->findByYear((int) $selectedYear) : null;
        $yearReadCount = count($yearBooks);
        $goalPercent = ($annualGoalTarget !== null && $annualGoalTarget > 0)
            ? min(100, (int) round(($yearReadCount / $annualGoalTarget) * 100))
            : 0;

        return [
            'current_year'        => $currentYear,
            'selected_year'       => $selectedYear,
            'selected_month'      => $selectedMonth,
            'is_all_time'         => $isAllTime,
            'available_years'     => $availableYears,
            'annual_goal'         => [
                'year'       => !$isAllTime ? (int) $selectedYear : null,
                'target'     => $annualGoalTarget,
                'read_count' => $yearReadCount,
                'percent'    => $goalPercent,
                'reached'    => $annualGoalTarget !== null && $yearReadCount >= $annualGoalTarget,
            ],
            'kpis'                => [
                'books_read'        => $booksReadCount,
                'total_pages'       => $totalPages,
                'avg_rating'        => $avgRating,
                'rated_count'       => $ratedCount,
                'avg_days_per_book' => $avgDaysPerBook,
                'timed_books_count' => $timedBooksCount,
                'longest_book'      => $longestBook,
                'shortest_book'     => $shortestBook,
                'best_month'        => $bestMonth,
                'total_quotes'      => $quoteSummary['total'],
            ],
            'charts'              => [
                'monthly'   => $monthlySeries,
                'yearly'    => $yearlySeries,
                'max_books' => $maxChartBooks,
                'max_pages' => $maxChartPages,
            ],
            'top_genres'          => $topGenres,
            'top_authors'         => $topAuthors,
            'rating_distribution' => $ratingDistribution,
            'formats'             => $formatsBreakdown,
            'library_summary'     => $librarySummary,
            'recap'               => [
                'title'          => $recapTitle,
                'subtitle'       => $recapSubtitle,
                'podium'         => $podium,
                'collage'        => $collage,
                'total_in_period'=> $booksReadCount,
                'top_genre'      => $topGenres[0] ?? null,
                'top_author'     => $topAuthors[0] ?? null,
                'featured_quote' => $quoteSummary['featured'],
                'total_quotes'   => $quoteSummary['total'],
            ],
        ];
    }

    /**
     * Extreu l'any, el mes i la data de referència d'un llibre llegit (`end_date` o `created_at` local).
     *
     * @param array<string, mixed> $book
     * @return array{year: ?int, month: ?int, date: string}
     */
    private function extractReadingYearMonth(array $book): array
    {
        $endDate = trim((string) ($book['end_date'] ?? ''));
        if ($endDate !== '' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $endDate, $m)) {
            return [
                'year'  => (int) $m[1],
                'month' => (int) $m[2],
                'date'  => $endDate,
            ];
        }

        $createdAt = trim((string) ($book['created_at'] ?? ''));
        if ($createdAt !== '') {
            try {
                $dt = new DateTimeImmutable($createdAt, new DateTimeZone('UTC'));
                $local = $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
                return [
                    'year'  => (int) $local->format('Y'),
                    'month' => (int) $local->format('n'),
                    'date'  => $local->format('Y-m-d'),
                ];
            } catch (Throwable) {
                if (preg_match('/^(\d{4})-(\d{2})/', $createdAt, $m)) {
                    return [
                        'year'  => (int) $m[1],
                        'month' => (int) $m[2],
                        'date'  => substr($createdAt, 0, 10),
                    ];
                }
            }
        }

        return ['year' => null, 'month' => null, 'date' => ''];
    }

    /**
     * Calcula els dies invertits en un llibre (inclusiu: inici i final el mateix dia = 1 dia).
     */
    private function computeReadingDays(?string $startDate, ?string $endDate): ?int
    {
        if (empty($startDate) || empty($endDate)) {
            return null;
        }

        try {
            $start = new DateTimeImmutable($startDate);
            $end = new DateTimeImmutable($endDate);
            if ($end < $start) {
                return null;
            }
            $diff = $start->diff($end)->days;
            return ($diff === false) ? null : ((int) $diff + 1);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Obté el nombre total de cites i la cita destacada dels llibres llegits en el període.
     *
     * @param array<int, array<string, mixed>> $periodBooks
     * @return array{total: int, featured: ?array<string, mixed>}
     */
    private function fetchPeriodQuotesSummary(array $periodBooks): array
    {
        if (empty($periodBooks)) {
            return ['total' => 0, 'featured' => null];
        }

        $bookMap = [];
        $ids = [];
        foreach ($periodBooks as $book) {
            $id = (int) $book['id'];
            $ids[] = $id;
            $bookMap[$id] = $book;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id, book_id, text, page, created_at FROM quotes WHERE book_id IN ({$placeholders}) ORDER BY created_at DESC, id DESC"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            return ['total' => 0, 'featured' => null];
        }

        // Escollim la cita destacada: prioritzem la del llibre millor puntuat (i d'entre elles, la més recent)
        $bestRow = null;
        $bestRating = -1.0;

        foreach ($rows as $row) {
            $bookId = (int) $row['book_id'];
            $book = $bookMap[$bookId] ?? null;
            $rating = ($book !== null && $book['rating'] !== null) ? (float) $book['rating'] : 0.0;

            if ($bestRow === null || $rating > $bestRating) {
                $bestRow = $row;
                $bestRating = $rating;
            }
        }

        $featured = null;
        if ($bestRow !== null) {
            $b = $bookMap[(int) $bestRow['book_id']] ?? null;
            $featured = [
                'id'          => (int) $bestRow['id'],
                'book_id'     => (int) $bestRow['book_id'],
                'text'        => (string) $bestRow['text'],
                'page'        => $bestRow['page'] !== null ? (int) $bestRow['page'] : null,
                'book_title'  => $b !== null ? (string) $b['title'] : '',
                'book_author' => $b !== null ? (string) $b['author'] : '',
            ];
        }

        return [
            'total'    => count($rows),
            'featured' => $featured,
        ];
    }

    /**
     * Retalla un llibre als camps necessaris per a targetes de podi, collage i rècords.
     *
     * @param array<string, mixed> $book
     * @return array<string, mixed>
     */
    private function slimBook(array $book): array
    {
        return [
            'id'         => (int) $book['id'],
            'title'      => (string) $book['title'],
            'author'     => (string) $book['author'],
            'cover_url'  => $book['cover_url'] !== null ? (string) $book['cover_url'] : null,
            'rating'     => $book['rating'] !== null ? (float) $book['rating'] : null,
            'page_count' => $book['page_count'] !== null ? (int) $book['page_count'] : null,
        ];
    }
}
