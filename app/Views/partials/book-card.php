<?php
/**
 * Vista parcial reutilitzable per renderitzar una targeta de llibre a la prestatgeria.
 * Rep la variable `$book` des de `app/Views/books/index.php`.
 * Totes les sortides passen per `e()` (protecció XSS).
 */

declare(strict_types=1);

$id = (int) $book['id'];
$title = (string) $book['title'];
$author = (string) $book['author'];
$status = (string) ($book['status'] ?? 'PER_LLEGIR');
$statusMeta = BOOK_STATUSES[$status] ?? BOOK_STATUSES['PER_LLEGIR'];
$format = (string) ($book['format'] ?? 'PAPER');
$formatLabel = BOOK_FORMATS[$format] ?? 'Paper';
$coverUrl = $book['cover_url'] !== null ? (string) $book['cover_url'] : '';
$rating = $book['rating'] !== null ? (float) $book['rating'] : null;
$genresList = parseGenres((string) ($book['genres'] ?? ''));
$genresLower = implode('|', array_map(static fn(string $g): string => mb_strtolower($g, 'UTF-8'), $genresList));
$endDate = (string) ($book['end_date'] ?? '');
$updatedAt = (string) ($book['updated_at'] ?? '');
$progress = computeBookProgress($book);
$showCardProgress = ($status === 'LLEGINT' && $progress['has_progress']);
$seriesName = trim((string) ($book['series_name'] ?? ''));
$seriesNumber = isset($book['series_number']) && $book['series_number'] !== null ? (float) $book['series_number'] : null;
$seriesLabel = formatSeriesLabel($seriesName, $seriesNumber);
$borrowedFrom = empty($book['is_owned']) ? trim((string) ($book['borrowed_from'] ?? '')) : '';

$fallbackPalettes = [
    'from-forest-700 to-forest-600 text-paper-50',
    'from-terracotta-700 to-terracotta-600 text-paper-50',
    'from-ink-900 to-ink-700 text-paper-50',
    'from-amber-900 to-amber-800 text-paper-50',
    'from-stone-700 to-stone-600 text-paper-50',
];
$paletteClass = $fallbackPalettes[$id % count($fallbackPalettes)];
?>
<article
    class="book-card group bg-paper-50 rounded-2xl border border-paper-300/90 overflow-hidden flex flex-col transition-all duration-200 hover:-translate-y-1"
    data-book-card
    data-id="<?= $id ?>"
    data-title="<?= e(mb_strtolower($title, 'UTF-8')) ?>"
    data-author="<?= e(mb_strtolower($author, 'UTF-8')) ?>"
    data-status="<?= e($status) ?>"
    data-genres="<?= e($genresLower) ?>"
    data-rating="<?= $rating !== null ? e((string) $rating) : '' ?>"
    data-series="<?= e(mb_strtolower($seriesName, 'UTF-8')) ?>"
    data-series-number="<?= $seriesNumber !== null ? e((string) $seriesNumber) : '' ?>"
    data-end-date="<?= e($endDate) ?>"
    data-updated-at="<?= e($updatedAt) ?>"
>
    <a href="/llibres/<?= $id ?>" class="book-card-link flex flex-col flex-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-600 rounded-2xl">
        <!-- Portada en proporció 2:3 -->
        <div class="book-card-cover relative aspect-[2/3] w-full bg-paper-200 overflow-hidden book-cover-frame">
            <?php if ($coverUrl !== ''): ?>
                <img
                    src="<?= e($coverUrl) ?>"
                    alt="Portada de <?= e($title) ?>"
                    loading="lazy"
                    class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                    onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                >
                <div class="hidden w-full h-full bg-gradient-to-br <?= $paletteClass ?> p-5 flex flex-col justify-between relative">
                    <div class="text-[10px] uppercase tracking-[0.2em] opacity-75">NeusiiReads</div>
                    <div>
                        <h3 class="font-serif text-lg font-semibold leading-snug line-clamp-4"><?= e($title) ?></h3>
                        <p class="mt-2 text-xs opacity-80 line-clamp-2"><?= e($author) ?></p>
                    </div>
                    <div class="w-8 h-0.5 bg-paper-50/40 rounded-full"></div>
                </div>
            <?php else: ?>
                <div class="w-full h-full bg-gradient-to-br <?= $paletteClass ?> p-5 flex flex-col justify-between relative">
                    <div class="text-[10px] uppercase tracking-[0.2em] opacity-75">NeusiiReads</div>
                    <div>
                        <h3 class="font-serif text-lg font-semibold leading-snug line-clamp-4"><?= e($title) ?></h3>
                        <p class="mt-2 text-xs opacity-80 line-clamp-2"><?= e($author) ?></p>
                    </div>
                    <div class="w-8 h-0.5 bg-paper-50/40 rounded-full"></div>
                </div>
            <?php endif; ?>

            <!-- Etiqueta d'estat superposada (en vista graella) -->
            <span class="book-card-overlay-badge absolute top-2 left-2 sm:top-2.5 sm:left-2.5 inline-flex items-center gap-1 sm:gap-1.5 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-[11px] font-medium border shadow-sm backdrop-blur-sm <?= e($statusMeta['badge_class']) ?>">
                <span class="w-1.5 h-1.5 rounded-full <?= e($statusMeta['dot_class']) ?>"></span>
                <?= e($statusMeta['label']) ?>
            </span>
        </div>

        <!-- Informació principal de la targeta -->
        <div class="book-card-body p-3 sm:p-4 flex flex-col flex-1 justify-between gap-2 min-w-0">
            <div class="book-card-heading min-w-0">
                <div class="book-card-list-status hidden items-center gap-1.5 mb-1">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium border <?= e($statusMeta['badge_class']) ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= e($statusMeta['dot_class']) ?>"></span>
                        <?= e($statusMeta['label']) ?>
                    </span>
                    <span class="text-[11px] text-ink-400"><?= e($formatLabel) ?></span>
                </div>
                <?php if ($seriesLabel !== ''): ?>
                    <p class="text-[11px] font-medium text-forest-700 truncate mb-0.5">
                        <?= e($seriesLabel) ?>
                    </p>
                <?php endif; ?>
                <h2 class="font-serif text-[15px] sm:text-[17px] font-semibold text-ink-900 leading-snug line-clamp-2 group-hover:text-forest-700 transition-colors">
                    <?= e($title) ?>
                </h2>
                <p class="text-xs sm:text-sm text-ink-500 mt-0.5 line-clamp-1">
                    <?= e($author) ?>
                </p>
                <?php if ($borrowedFrom !== ''): ?>
                    <p class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-violet-500/15 text-violet-600 dark:text-violet-300 max-w-full truncate">
                        <span>Prestat per: <?= e($borrowedFrom) ?></span>
                    </p>
                <?php endif; ?>
            </div>

            <div class="book-card-meta pt-2 border-t border-paper-200 flex flex-col gap-1.5">
                <?php if ($showCardProgress): ?>
                    <div class="w-full mb-0.5">
                        <div class="flex items-center justify-between gap-2 text-[10px] sm:text-[11px] font-medium text-forest-700 mb-1">
                            <span>
                                Pàg. <?= (int) $progress['current_page'] ?><?= $progress['page_count'] !== null ? ' / ' . (int) $progress['page_count'] : '' ?>
                            </span>
                            <?php if ($progress['percent'] !== null): ?>
                                <span class="font-semibold"><?= (int) $progress['percent'] ?>%</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($progress['percent'] !== null): ?>
                            <div class="w-full h-1.5 rounded-full bg-paper-200 overflow-hidden">
                                <div class="h-full rounded-full bg-forest-600" style="width: <?= (int) $progress['percent'] ?>%"></div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                    <?= renderStarsHtml($rating, 'w-3.5 h-3.5') ?>
                    <span class="book-card-grid-format text-[10px] sm:text-[11px] text-ink-400 shrink-0"><?= e($formatLabel) ?></span>
                </div>

                <?php if (!empty($genresList)): ?>
                    <div class="flex flex-wrap gap-1 mt-0.5">
                        <?php foreach (array_slice($genresList, 0, 2) as $genre): ?>
                            <span class="text-[10px] px-2 py-0.5 rounded-md bg-paper-200/80 text-ink-500 truncate max-w-[110px]">
                                <?= e($genre) ?>
                            </span>
                        <?php endforeach; ?>
                        <?php if (count($genresList) > 2): ?>
                            <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-paper-200/60 text-ink-400">
                                +<?= count($genresList) - 2 ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </a>
</article>
