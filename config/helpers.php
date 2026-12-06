<?php
/**
 * Constants i funcions auxiliars de presentació i sanejament per a NeusiiReads.
 *
 * Inclou:
 * - Escapat segur contra XSS (`e()`).
 * - Constants d'estats de lectura, formats i gèneres suggerits en català.
 * - Validació i formatatge de dates, puntuacions (mitges estrelles) i URLs de portada.
 */

declare(strict_types=1);

$appTimezone = getenv('TZ');
if ($appTimezone !== false && trim($appTimezone) !== '') {
    @date_default_timezone_set(trim($appTimezone));
}

/**
 * Estats possibles d'un llibre al diari de lectura.
 */
const BOOK_STATUSES = [
    'LLEGINT' => [
        'label'          => 'Llegint',
        'badge_class'    => 'bg-forest-50 text-forest-700 border-forest-200',
        'dot_class'      => 'bg-forest-600',
        'active_class'   => 'bg-forest-600 text-paper-50 border-forest-600 shadow-sm ring-2 ring-forest-600/25',
        'inactive_class' => 'bg-paper-50 text-ink-700 border-paper-300 hover:border-forest-500 hover:bg-forest-50',
    ],
    'LLEGIT' => [
        'label'          => 'Llegit',
        'badge_class'    => 'bg-amber-50 text-amber-900 border-amber-200',
        'dot_class'      => 'bg-amberstar-500',
        'active_class'   => 'bg-amberstar-500 text-paper-50 border-amberstar-500 shadow-sm ring-2 ring-amberstar-500/30',
        'inactive_class' => 'bg-paper-50 text-ink-700 border-paper-300 hover:border-amberstar-400 hover:bg-amber-50',
    ],
    'PER_LLEGIR' => [
        'label'          => 'Per llegir',
        'badge_class'    => 'bg-paper-200 text-ink-700 border-paper-300',
        'dot_class'      => 'bg-ink-400',
        'active_class'   => 'bg-ink-900 text-paper-50 border-ink-900 shadow-sm ring-2 ring-ink-900/20',
        'inactive_class' => 'bg-paper-50 text-ink-700 border-paper-300 hover:border-ink-500 hover:bg-paper-200',
    ],
    'ABANDONAT' => [
        'label'          => 'Abandonat',
        'badge_class'    => 'bg-terracotta-50 text-terracotta-700 border-terracotta-200',
        'dot_class'      => 'bg-terracotta-500',
        'active_class'   => 'bg-terracotta-600 text-paper-50 border-terracotta-600 shadow-sm ring-2 ring-terracotta-600/25',
        'inactive_class' => 'bg-paper-50 text-ink-700 border-paper-300 hover:border-terracotta-500 hover:bg-terracotta-50',
    ],
    'DESITJAT' => [
        'label'          => 'Desitjat',
        'badge_class'    => 'bg-rose-50 text-rose-700 border-rose-200',
        'dot_class'      => 'bg-rose-500',
        'active_class'   => 'bg-rose-600 text-paper-50 border-rose-600 shadow-sm ring-2 ring-rose-600/25',
        'inactive_class' => 'bg-paper-50 text-ink-700 border-paper-300 hover:border-rose-500 hover:bg-rose-50',
    ],
];

/**
 * Formats de lectura disponibles.
 */
const BOOK_FORMATS = [
    'PAPER'       => 'Paper',
    'EBOOK'       => 'eBook',
    'AUDIOLLIBRE' => 'Audiollibre',
];

/**
 * Gèneres suggerits per agilitzar l'etiquetatge.
 */
const SUGGESTED_GENRES = [
    'Novel·la',
    'Fantasia',
    'Ciència-ficció',
    'Romàntica',
    'Thriller',
    'Històrica',
    'Assaig',
    'Poesia',
    'Clàssic',
    'Biografia',
    'Còmic',
    'Juvenil',
];

/**
 * Escapa qualsevol text abans d'imprimir-lo dins d'HTML (protecció contra XSS).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Afegeix un paràmetre de versió basat en `filemtime` als assets locals per evitar problemes de memòria cau.
 */
function assetUrl(string $path): string
{
    $cleanPath = '/' . ltrim($path, '/');
    $fullPath = dirname(__DIR__) . '/public' . $cleanPath;
    if (is_file($fullPath)) {
        $mtime = filemtime($fullPath);
        if ($mtime !== false) {
            return $cleanPath . '?v=' . $mtime;
        }
    }

    return $cleanPath;
}

/**
 * Valida que una URL de portada sigui segura:
 * - Ruta servida pel controlador local `/uploads/<fitxer>.<ext>`
 * - O URL externa http/https vàlida (per exemple, Open Library).
 */
function sanitizeCoverUrl(?string $url): ?string
{
    if ($url === null) {
        return null;
    }

    $trimmed = trim($url);
    if ($trimmed === '') {
        return null;
    }

    // Ruta local segura servida per UploadController::show()
    if (preg_match('#^/uploads/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif)$#i', $trimmed)) {
        return $trimmed;
    }

    // Compatibilitat si existís una ruta antiga `data/uploads/...`
    if (preg_match('#^data/uploads/([a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif))$#i', $trimmed, $m)) {
        return '/uploads/' . $m[1];
    }

    // URL externa http o https vàlida
    if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if ($scheme === 'http' || $scheme === 'https') {
            return $trimmed;
        }
    }

    return null;
}

/**
 * Normalitza una cadena de gèneres separats per comes (sense duplicats ni espais sobrers).
 */
function normalizeGenres(string $rawGenres): string
{
    $parts = array_filter(
        array_map('trim', explode(',', $rawGenres)),
        static fn(string $g): bool => $g !== ''
    );

    $unique = [];
    foreach ($parts as $genre) {
        $key = mb_strtolower($genre, 'UTF-8');
        if (!isset($unique[$key])) {
            $unique[$key] = $genre;
        }
    }

    return implode(', ', array_values($unique));
}

/**
 * Converteix la cadena de gèneres d'un llibre en un array net.
 *
 * @return array<int, string>
 */
function parseGenres(?string $genres): array
{
    if ($genres === null || trim($genres) === '') {
        return [];
    }

    return array_values(array_filter(
        array_map('trim', explode(',', $genres)),
        static fn(string $g): bool => $g !== ''
    ));
}

/**
 * Valida una data en format YYYY-MM-DD (o retorna null si és buida).
 */
function sanitizeDate(?string $date): ?string
{
    if ($date === null || trim($date) === '') {
        return null;
    }

    $trimmed = trim($date);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
        return null;
    }

    [$year, $month, $day] = array_map('intval', explode('-', $trimmed));
    if (!checkdate($month, $day, $year)) {
        return null;
    }

    return $trimmed;
}

/**
 * Formata una data YYYY-MM-DD en català llegible (ex: "14 de març de 2026").
 */
function formatDateCatalan(?string $isoDate): string
{
    if ($isoDate === null || trim($isoDate) === '') {
        return '';
    }

    $timestamp = strtotime($isoDate);
    if ($timestamp === false) {
        return '';
    }

    $months = [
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

    $day   = (int) date('j', $timestamp);
    $month = (int) date('n', $timestamp);
    $year  = (int) date('Y', $timestamp);

    return sprintf('%d %s de %d', $day, $months[$month] ?? '', $year);
}

/**
 * Converteix una marca temporal UTC de SQLite (`CURRENT_TIMESTAMP`) a la zona horària local de PHP.
 */
function formatUtcTimestampLocal(?string $utcTimestamp, string $format = 'd/m/Y H:i'): string
{
    if ($utcTimestamp === null || trim($utcTimestamp) === '') {
        return '';
    }

    try {
        $dt = new DateTimeImmutable(trim($utcTimestamp), new DateTimeZone('UTC'));
        $localTz = new DateTimeZone(date_default_timezone_get());
        return $dt->setTimezone($localTz)->format($format);
    } catch (Throwable) {
        return '';
    }
}

/**
 * Valida i arrodoneix la puntuació a passos de 0.5 entre 0.5 i 5.0 (o null).
 */
function sanitizeRating(mixed $value): ?float
{
    if ($value === null || $value === '' || !is_numeric($value)) {
        return null;
    }

    $num = (float) $value;
    if ($num <= 0) {
        return null;
    }

    $clamped = min(5.0, max(0.5, $num));
    return round($clamped * 2) / 2;
}

/**
 * Formata una puntuació numèrica amb coma decimal catalana (ex: 4.5 -> "4,5").
 */
function formatRating(?float $rating): string
{
    if ($rating === null) {
        return '';
    }

    if (fmod($rating, 1.0) === 0.0) {
        return (string) (int) $rating;
    }

    return str_replace('.', ',', number_format($rating, 1));
}

/**
 * Genera l'HTML de les 5 estrelles (plenes, mitges o buides) per a una puntuació.
 */
function renderStarsHtml(?float $rating, string $sizeClass = 'w-4 h-4'): string
{
    if ($rating === null) {
        return '<span class="text-xs text-ink-400 italic">Sense puntuació</span>';
    }

    $html = '<span class="inline-flex items-center gap-0.5" aria-label="Puntuació: ' . e(formatRating($rating)) . ' de 5 estrelles">';

    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<svg class="' . e($sizeClass) . ' text-amberstar-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
                   . '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>'
                   . '</svg>';
        } elseif ($rating >= ($i - 0.5)) {
            $clipId = 'half-star-' . $i . '-' . bin2hex(random_bytes(3));
            $html .= '<svg class="' . e($sizeClass) . ' text-amberstar-500" viewBox="0 0 24 24" aria-hidden="true">'
                   . '<defs><clipPath id="' . $clipId . '"><rect x="0" y="0" width="12" height="24"/></clipPath></defs>'
                   . '<path class="text-paper-300" fill="currentColor" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>'
                   . '<path fill="currentColor" clip-path="url(#' . $clipId . ')" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>'
                   . '</svg>';
        } else {
            $html .= '<svg class="' . e($sizeClass) . ' text-paper-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
                   . '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>'
                   . '</svg>';
        }
    }

    $html .= '<span class="ml-1.5 text-xs font-medium text-ink-500">' . e(formatRating($rating)) . '</span>';
    $html .= '</span>';

    return $html;
}

/**
 * Construeix els enllaços de cerca cap a llibreries en línia per comprar un llibre.
 * Prioritza l'ISBN net (sense guions) quan existeix, o bé títol + autor com a alternativa.
 *
 * @param array<string, mixed> $book
 * @return array<int, array{name: string, subtitle: string, url: string}>
 */
function buildBookBuyLinks(array $book): array
{
    $rawIsbn = trim((string) ($book['isbn'] ?? ''));
    $cleanIsbn = preg_replace('/[^0-9Xx]/', '', $rawIsbn) ?? '';

    if (strlen($cleanIsbn) === 10 || strlen($cleanIsbn) === 13) {
        $query = $cleanIsbn;
    } else {
        $title = trim((string) ($book['title'] ?? ''));
        $author = trim((string) ($book['author'] ?? ''));
        $query = trim($title . ' ' . $author);
    }

    if ($query === '') {
        return [];
    }

    $encoded = rawurlencode($query);

    return [
        [
            'name'     => 'TodosTusLibros',
            'subtitle' => 'Llibreries independents',
            'url'      => 'https://www.todostuslibros.com/busquedas?keyword=' . $encoded,
        ],
        [
            'name'     => 'Abacus',
            'subtitle' => 'Llibreria cooperativa',
            'url'      => 'https://www.abacus.coop/ca/cerca?q=' . $encoded,
        ],
        [
            'name'     => 'La Central',
            'subtitle' => 'Llibreria literària',
            'url'      => 'https://www.lacentral.com/web/search/?q=' . $encoded,
        ],
        [
            'name'     => 'Casa del Llibre',
            'subtitle' => 'Catàleg general',
            'url'      => 'https://www.casadellibro.com/busqueda-libros?busqueda=' . $encoded,
        ],
        [
            'name'     => 'Amazon',
            'subtitle' => 'Paper i eBook',
            'url'      => 'https://www.amazon.es/s?k=' . $encoded . '&i=stripbooks',
        ],
    ];
}

/**
 * Calcula el progrés de lectura d'un llibre basat únicament en pàgines (`current_page` / `page_count`).
 *
 * @param array<string, mixed> $book
 * @return array{current_page: ?int, page_count: ?int, percent: ?int, has_progress: bool}
 */
function computeBookProgress(array $book): array
{
    $currentPage = isset($book['current_page']) && $book['current_page'] !== null
        ? (int) $book['current_page']
        : null;
    $pageCount = isset($book['page_count']) && $book['page_count'] !== null
        ? (int) $book['page_count']
        : null;

    $hasProgress = ($currentPage !== null && $currentPage > 0);
    $percent = null;

    if ($hasProgress && $pageCount !== null && $pageCount > 0) {
        $percent = min(100, (int) round(($currentPage / $pageCount) * 100));
    }

    return [
        'current_page' => $hasProgress ? $currentPage : null,
        'page_count'   => ($pageCount !== null && $pageCount > 0) ? $pageCount : null,
        'percent'      => $percent,
        'has_progress' => $hasProgress,
    ];
}

/**
 * Formata el número de volum d'una saga (ex: 1.0 -> "1", 1.5 -> "1,5").
 */
function formatSeriesNumber(?float $number): string
{
    if ($number === null || $number <= 0) {
        return '';
    }

    if (abs($number - round($number)) < 0.001) {
        return (string) (int) round($number);
    }

    return rtrim(rtrim(str_replace('.', ',', number_format($number, 2, '.', '')), '0'), ',');
}

/**
 * Genera l'etiqueta completa d'una saga + volum (ex: "L'arxiu de les tempestes #1").
 */
function formatSeriesLabel(?string $seriesName, ?float $seriesNumber): string
{
    $name = trim((string) ($seriesName ?? ''));
    if ($name === '') {
        return '';
    }

    $num = formatSeriesNumber($seriesNumber);
    return $num !== '' ? "{$name} #{$num}" : $name;
}
