<?php
/**
 * Vista detallada d'un llibre (pàgina del diari: `/llibres/{id}`).
 * Rep `$book` i `$quotes` des de `BookController::show()`.
 */

declare(strict_types=1);

$status = (string) ($book['status'] ?? 'PER_LLEGIR');
$statusMeta = BOOK_STATUSES[$status] ?? BOOK_STATUSES['PER_LLEGIR'];
$format = (string) ($book['format'] ?? 'PAPER');
$formatLabel = BOOK_FORMATS[$format] ?? 'Paper';
$coverUrl = $book['cover_url'] !== null ? (string) $book['cover_url'] : '';
$rating = $book['rating'] !== null ? (float) $book['rating'] : null;
$genresList = parseGenres((string) ($book['genres'] ?? ''));
$buyLinks = buildBookBuyLinks($book);
$isWishlist = ($status === 'DESITJAT');
$progress = computeBookProgress($book);
$seriesName = trim((string) ($book['series_name'] ?? ''));
$seriesNumber = isset($book['series_number']) && $book['series_number'] !== null ? (float) $book['series_number'] : null;
$seriesLabel = formatSeriesLabel($seriesName, $seriesNumber);
$seriesBooks = $seriesBooks ?? [];
$readingSessions = $readingSessions ?? [];
$usedLocations = $usedLocations ?? [];
$isOwned = !empty($book['is_owned']);
$shelfLocation = trim((string) ($book['shelf_location'] ?? ''));
$lentTo = trim((string) ($book['lent_to'] ?? ''));
$borrowedFrom = !$isOwned ? trim((string) ($book['borrowed_from'] ?? '')) : '';
?>

<div id="book-detail-page" data-book-id="<?= (int) $book['id'] ?>">
    <!-- Barra superior -->
    <div class="flex flex-wrap items-center justify-between gap-2.5 mb-5 sm:mb-6">
        <a href="/"
           class="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-forest-700 transition-colors">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            <span class="hidden sm:inline">Tornar a la prestatgeria</span>
            <span class="sm:hidden">Prestatgeria</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="/llibres/<?= (int) $book['id'] ?>/editar"
               class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl border border-paper-300 bg-paper-50 text-ink-700 text-xs sm:text-sm font-medium hover:bg-paper-200 transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                </svg>
                <span>Editar</span>
            </a>

            <button type="button"
                    id="open-delete-modal-btn"
                    class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl border border-terracotta-200 bg-terracotta-50 text-terracotta-700 text-xs sm:text-sm font-medium hover:bg-terracotta-100 transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 6h18"/>
                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                </svg>
                <span>Eliminar</span>
            </button>
        </div>
    </div>

    <!-- Doble pàgina de diari -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-7 items-start">

        <!-- Columna esquerra: Portada i metadades -->
        <aside class="lg:col-span-4 space-y-5">
            <div class="bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-sm">
                <div class="max-w-[175px] sm:max-w-[240px] mx-auto aspect-[2/3] rounded-xl overflow-hidden bg-paper-200 book-cover-frame book-cover-large relative">
                    <?php if ($coverUrl !== ''): ?>
                        <img src="<?= e($coverUrl) ?>"
                             alt="Portada de <?= e($book['title']) ?>"
                             class="w-full h-full object-cover"
                             onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                        <div class="hidden w-full h-full bg-gradient-to-br from-forest-700 to-forest-600 text-paper-50 p-6 flex flex-col justify-between">
                            <span class="text-[10px] uppercase tracking-[0.2em] opacity-75">NeusiiReads</span>
                            <div>
                                <p class="font-serif text-xl font-semibold leading-snug"><?= e($book['title']) ?></p>
                                <p class="text-xs opacity-80 mt-2"><?= e($book['author']) ?></p>
                            </div>
                            <div class="w-10 h-0.5 bg-paper-50/40 rounded-full"></div>
                        </div>
                    <?php else: ?>
                        <div class="w-full h-full bg-gradient-to-br from-forest-700 to-forest-600 text-paper-50 p-6 flex flex-col justify-between">
                            <span class="text-[10px] uppercase tracking-[0.2em] opacity-75">NeusiiReads</span>
                            <div>
                                <p class="font-serif text-xl font-semibold leading-snug"><?= e($book['title']) ?></p>
                                <p class="text-xs opacity-80 mt-2"><?= e($book['author']) ?></p>
                            </div>
                            <div class="w-10 h-0.5 bg-paper-50/40 rounded-full"></div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Canvi ràpid d'estat i puntuació -->
                <div class="mt-6 pt-5 border-t border-paper-200 space-y-4">
                    <div>
                        <span class="block text-xs uppercase tracking-wider text-ink-500 font-semibold mb-2">
                            Estat de lectura
                        </span>
                        <div id="quick-status-group"
                             data-current-status="<?= e($status) ?>"
                             class="grid grid-cols-2 gap-2"
                             role="radiogroup"
                             aria-label="Estat de lectura">
                            <?php foreach (BOOK_STATUSES as $key => $meta): ?>
                                <?php
                                $isSelected = ($status === $key);
                                $spanClass = ($key === 'DESITJAT') ? 'col-span-2' : '';
                                ?>
                                <button type="button"
                                        data-quick-status="<?= e($key) ?>"
                                        data-active-class="<?= e($meta['active_class']) ?>"
                                        data-inactive-class="<?= e($meta['inactive_class']) ?>"
                                        data-dot-class="<?= e($meta['dot_class']) ?>"
                                        data-span-class="<?= e($spanClass) ?>"
                                        aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
                                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border transition-all <?= e($spanClass) ?> <?= e($isSelected ? $meta['active_class'] : $meta['inactive_class']) ?>">
                                    <span data-status-dot class="w-2 h-2 rounded-full shrink-0 <?= e($isSelected ? 'bg-paper-50' : $meta['dot_class']) ?>"></span>
                                    <span><?= e($key === 'DESITJAT' ? 'Llista de desitjos' : $meta['label']) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <span class="block text-xs uppercase tracking-wider text-ink-400 font-semibold mb-1.5">
                            Puntuació
                        </span>
                        <div class="flex items-center justify-between gap-2">
                            <div id="detail-star-picker"
                                 class="inline-flex items-center gap-0.5"
                                 data-initial-rating="<?= $rating !== null ? e((string) $rating) : '' ?>"></div>
                            <span id="detail-rating-label" class="text-xs font-medium text-ink-500">
                                <?= $rating !== null ? e(formatRating($rating)) . ' / 5' : 'Sense nota' ?>
                            </span>
                        </div>
                    </div>
                    <!-- Progrés de lectura en curs (només per pàgines) -->
                    <div id="reading-progress-section"
                         data-page-count="<?= $progress['page_count'] !== null ? (int) $progress['page_count'] : '' ?>"
                         class="<?= $status === 'LLEGINT' ? '' : 'hidden' ?> pt-3 border-t border-paper-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs uppercase tracking-wider text-forest-700 font-semibold">
                                Progrés de lectura
                            </span>
                            <div class="flex items-center gap-1.5">
                                <span id="progress-save-status" class="text-[11px] text-ink-400" aria-live="polite"></span>
                                <span id="detail-progress-percent" class="text-xs font-semibold text-forest-700">
                                    <?php if ($progress['percent'] !== null): ?>
                                        <?= (int) $progress['percent'] ?>%
                                    <?php elseif ($progress['has_progress']): ?>
                                        pàg. <?= (int) $progress['current_page'] ?>
                                    <?php else: ?>
                                        0%
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <?php if ($progress['page_count'] !== null): ?>
                            <div class="w-full h-2 rounded-full bg-paper-200 overflow-hidden">
                                <div id="detail-progress-bar"
                                     class="h-full rounded-full bg-forest-600 transition-all duration-300"
                                     style="width: <?= $progress['percent'] !== null ? (int) $progress['percent'] : 0 ?>%"></div>
                            </div>
                        <?php endif; ?>

                        <div class="flex items-center gap-2">
                            <label for="quick-current-page" class="sr-only">Pàgina actual</label>
                            <input type="number"
                                   id="quick-current-page"
                                   min="0"
                                   max="<?= $progress['page_count'] !== null ? (int) $progress['page_count'] : 50000 ?>"
                                   value="<?= $progress['current_page'] !== null ? (int) $progress['current_page'] : '' ?>"
                                   placeholder="Pàg."
                                   class="w-24 px-3 py-1.5 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                            <span class="text-xs text-ink-500 flex-1 min-w-0 truncate">
                                <?= $progress['page_count'] !== null ? '/ ' . (int) $progress['page_count'] . ' pàg.' : 'pàg. actual' ?>
                            </span>
                            <div class="inline-flex items-center gap-1 shrink-0">
                                <button type="button"
                                        data-progress-bump="10"
                                        class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                    +10
                                </button>
                                <button type="button"
                                        data-progress-bump="25"
                                        class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                    +25
                                </button>
                            </div>
                        </div>

                        <?php if ($progress['page_count'] === null): ?>
                            <p class="text-[11px] text-ink-400">
                                Afegeix les pàgines totals a <a href="/llibres/<?= (int) $book['id'] ?>/editar" class="underline hover:text-forest-700">Editar</a> per veure la barra de %.
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Dates ràpides amb autoguardat -->
                    <div class="pt-3 border-t border-paper-200 space-y-3">
                        <span class="block text-xs uppercase tracking-wider text-ink-400 font-semibold">
                            Dates de lectura
                        </span>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="quick-start-date" class="text-xs font-medium text-ink-500">Inici</label>
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" data-quick-date-preset="0" data-quick-date-field="start_date"
                                            class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                        Avui
                                    </button>
                                    <button type="button" data-quick-date-preset="-1" data-quick-date-field="start_date"
                                            class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                        Ahir
                                    </button>
                                    <button type="button" data-quick-date-clear="start_date"
                                            class="<?= !empty($book['start_date']) ? '' : 'hidden' ?> px-1.5 py-0.5 rounded-md text-[11px] font-medium text-ink-400 hover:text-terracotta-600 transition-colors"
                                            title="Esborrar data d'inici">
                                        ×
                                    </button>
                                </div>
                            </div>
                            <input type="date"
                                   id="quick-start-date"
                                   value="<?= !empty($book['start_date']) ? e((string) $book['start_date']) : '' ?>"
                                   class="w-full min-w-0 px-3 py-2 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="quick-end-date" class="text-xs font-medium text-ink-500">Final</label>
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" data-quick-date-preset="0" data-quick-date-field="end_date"
                                            class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                        Avui
                                    </button>
                                    <button type="button" data-quick-date-preset="-1" data-quick-date-field="end_date"
                                            class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                        Ahir
                                    </button>
                                    <button type="button" data-quick-date-clear="end_date"
                                            class="<?= !empty($book['end_date']) ? '' : 'hidden' ?> px-1.5 py-0.5 rounded-md text-[11px] font-medium text-ink-400 hover:text-terracotta-600 transition-colors"
                                            title="Esborrar data de finalització">
                                        ×
                                    </button>
                                </div>
                            </div>
                            <input type="date"
                                   id="quick-end-date"
                                   value="<?= !empty($book['end_date']) ? e((string) $book['end_date']) : '' ?>"
                                   class="w-full min-w-0 px-3 py-2 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>
                    </div>
                </div>

                <!-- Fitxa tècnica -->
                <dl class="mt-5 pt-5 border-t border-paper-200 space-y-2.5 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-ink-400">Format</dt>
                        <dd class="font-medium text-ink-900"><?= e($formatLabel) ?></dd>
                    </div>

                    <?php if ($book['page_count'] !== null): ?>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-ink-400">Pàgines</dt>
                            <dd class="font-medium text-ink-900"><?= (int) $book['page_count'] ?> pàg.</dd>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($book['chapter_count']) && $book['chapter_count'] !== null): ?>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-ink-400">Capítols</dt>
                            <dd class="font-medium text-ink-900"><?= (int) $book['chapter_count'] ?> cap.</dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($seriesLabel !== ''): ?>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="text-ink-400 shrink-0">Saga</dt>
                            <dd class="font-medium text-right">
                                <a href="/?saga=<?= e(rawurlencode($seriesName)) ?>"
                                   class="text-forest-700 hover:underline">
                                    <?= e($seriesLabel) ?>
                                </a>
                            </dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($book['published_year'] !== null): ?>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-ink-400">Any de publicació</dt>
                            <dd class="font-medium text-ink-900"><?= (int) $book['published_year'] ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($book['isbn'])): ?>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-ink-400">ISBN</dt>
                            <dd class="font-mono text-xs text-ink-700 break-all text-right"><?= e($book['isbn']) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <?php if (!empty($genresList)): ?>
                    <div class="mt-5 pt-4 border-t border-paper-200">
                        <span class="block text-xs uppercase tracking-wider text-ink-400 font-semibold mb-2">Gèneres</span>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach ($genresList as $genre): ?>
                                <span class="px-2.5 py-1 rounded-full text-xs bg-paper-200/90 text-ink-700 font-medium">
                                    <?= e($genre) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Biblioteca de casa (en propietat, ubicació i préstec) -->
            <section id="detail-inventory-card"
                     class="bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-lg inline-flex items-center justify-center shrink-0 <?= $isOwned ? 'bg-forest-50 text-forest-700 border border-forest-200' : 'bg-paper-200 text-ink-500' ?>" aria-hidden="true">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                        </span>
                        <h2 class="text-xs uppercase tracking-wider font-semibold text-ink-500 truncate">
                            Biblioteca de casa
                        </h2>
                    </div>
                    <button type="button"
                            id="detail-owned-toggle"
                            data-owned="<?= $isOwned ? '1' : '0' ?>"
                            class="px-3 py-1 rounded-full text-xs font-semibold border transition-colors shrink-0 <?= $isOwned ? 'bg-forest-600 text-paper-50 border-forest-600' : 'bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200' ?>">
                        <?= $isOwned ? 'A casa ✓' : '+ Tinc a casa' ?>
                    </button>
                </div>

                <form id="detail-inventory-form" class="<?= $isOwned ? '' : 'hidden' ?> space-y-2.5 pt-2 border-t border-paper-200">
                    <div>
                        <label for="detail-shelf-location" class="block text-[11px] font-medium text-ink-500 mb-1">Ubicació / prestatge</label>
                        <input type="text"
                               id="detail-shelf-location"
                               list="detail-locations-datalist"
                               value="<?= e($shelfLocation) ?>"
                               placeholder="Ex: Menjador · Prestatge 2"
                               class="w-full px-3 py-1.5 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                        <?php if (!empty($usedLocations)): ?>
                            <datalist id="detail-locations-datalist">
                                <?php foreach ($usedLocations as $locOpt): ?>
                                    <option value="<?= e($locOpt) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="detail-lent-to" class="block text-[11px] font-medium text-ink-500 mb-1">Prestat a...</label>
                        <input type="text"
                               id="detail-lent-to"
                               value="<?= e($lentTo) ?>"
                               placeholder="Buit si el tens a casa"
                               class="w-full px-3 py-1.5 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-0.5">
                        <a href="/casa" class="text-[11px] font-medium text-forest-700 hover:underline">
                            Obrir inventari →
                        </a>
                        <button type="submit"
                                id="detail-inventory-save-btn"
                                class="px-3 py-1 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                            Guardar
                        </button>
                    </div>
                </form>

                <!-- Si el llibre NO és meu: control de si me l'han prestat -->
                <form id="detail-borrowed-form" class="<?= $isOwned ? 'hidden' : '' ?> space-y-2.5 pt-2 border-t border-paper-200">
                    <div>
                        <label for="detail-borrowed-from" class="block text-[11px] font-medium text-ink-500 mb-1">
                            Me l'han prestat (de...)
                        </label>
                        <input type="text"
                               id="detail-borrowed-from"
                               value="<?= e($borrowedFrom) ?>"
                               placeholder="Ex: Marta, Biblioteca..."
                               class="w-full px-3 py-1.5 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-0.5">
                        <button type="button"
                                id="detail-borrowed-clear-btn"
                                class="<?= $borrowedFrom !== '' ? '' : 'hidden' ?> text-[11px] font-medium text-violet-600 dark:text-violet-300 hover:underline">
                            Ja l'he tornat ✓
                        </button>
                        <a href="/casa" class="<?= $borrowedFrom !== '' ? 'hidden' : '' ?> text-[11px] font-medium text-forest-700 hover:underline" id="detail-borrowed-link">
                            Obrir inventari →
                        </a>
                        <button type="submit"
                                id="detail-borrowed-save-btn"
                                class="px-3 py-1 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                            Guardar
                        </button>
                    </div>
                </form>
            </section>

            <?php if (!empty($buyLinks)): ?>
                <!-- Enllaços discrets on comprar el llibre -->
                <section class="rounded-2xl sm:rounded-3xl p-4 sm:p-5 border shadow-sm transition-colors <?= $isWishlist ? 'bg-rose-50/70 border-rose-200' : 'bg-paper-50 border-paper-300/90' ?>">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <div>
                            <h2 class="text-xs uppercase tracking-wider font-semibold <?= $isWishlist ? 'text-rose-700' : 'text-ink-500' ?>">
                                On comprar aquest llibre
                            </h2>
                            <p class="text-[11px] text-ink-400 mt-0.5">
                                <?= !empty($book['isbn']) ? 'Cerca directa per ISBN' : 'Cerca per títol i autor' ?>
                            </p>
                        </div>
                        <span class="w-7 h-7 rounded-lg inline-flex items-center justify-center shrink-0 <?= $isWishlist ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-paper-200 text-ink-500' ?>" aria-hidden="true">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                                <path d="M3 6h18"/>
                                <path d="M16 10a4 4 0 0 1-8 0"/>
                            </svg>
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        <?php foreach ($buyLinks as $shop): ?>
                            <a href="<?= e($shop['url']) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="group flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-paper-300/80 bg-paper-50 hover:border-forest-500 hover:bg-forest-50/50 transition-colors">
                                <div class="min-w-0">
                                    <span class="block text-xs font-semibold text-ink-900 group-hover:text-forest-700 transition-colors truncate">
                                        <?= e($shop['name']) ?>
                                    </span>
                                    <span class="block text-[11px] text-ink-400 truncate">
                                        <?= e($shop['subtitle']) ?>
                                    </span>
                                </div>
                                <svg class="w-3.5 h-3.5 text-ink-400 group-hover:text-forest-700 shrink-0 transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                    <polyline points="15 3 21 3 21 9"/>
                                    <line x1="10" x2="21" y1="14" y2="3"/>
                                </svg>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </aside>

        <!-- Columna dreta: Títol + Ressenya + Cites + Notes -->
        <div class="lg:col-span-8 space-y-5 sm:space-y-6">
            <section class="bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl p-5 sm:p-8 shadow-sm">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span id="detail-status-badge"
                          class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium border <?= e($statusMeta['badge_class']) ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= e($statusMeta['dot_class']) ?>"></span>
                        <span><?= e($statusMeta['label']) ?></span>
                    </span>
                    <span class="text-xs text-ink-400">·</span>
                    <span class="text-xs text-ink-500"><?= e($formatLabel) ?></span>
                    <?php if ($seriesLabel !== ''): ?>
                        <span class="text-xs text-ink-400">·</span>
                        <a href="/?saga=<?= e(rawurlencode($seriesName)) ?>"
                           class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-forest-50 text-forest-700 border border-forest-200 hover:bg-forest-100 transition-colors">
                            <?= e($seriesLabel) ?>
                        </a>
                    <?php endif; ?>
                </div>

                <h1 class="font-serif text-2xl sm:text-4xl font-semibold text-ink-900 leading-tight break-words">
                    <?= e($book['title']) ?>
                </h1>
                <p class="font-serif italic text-base sm:text-xl text-ink-500 mt-1.5 break-words">
                    per <?= e($book['author']) ?>
                </p>
            </section>

            <?php if ($seriesName !== '' && count($seriesBooks) > 1): ?>
                <?php
                $sSummary = $seriesSummary ?? [
                    'total_count'      => count($seriesBooks),
                    'read_count'       => 0,
                    'progress_percent' => 0,
                    'is_started'       => false,
                    'is_completed'     => false,
                    'reading_book'     => null,
                    'next_book'        => null,
                    'reading_book_id'  => null,
                    'next_book_id'     => null,
                ];
                $sTargetBook = $sSummary['reading_book'] ?? $sSummary['next_book'];
                $sTargetNum = ($sTargetBook !== null && $sTargetBook['series_number'] !== null)
                    ? formatSeriesNumber((float) $sTargetBook['series_number'])
                    : '';
                ?>
                <!-- Altres volums de la mateixa saga -->
                <section class="bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-paper-200 mb-3.5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-serif text-lg sm:text-xl font-semibold text-ink-900">
                                    Saga: <?= e($seriesName) ?>
                                </h2>
                                <?php if (!empty($sSummary['is_completed'])): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-forest-50 text-forest-700 border border-forest-200">
                                        Completada
                                    </span>
                                <?php elseif (!empty($sSummary['is_started'])): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-900 border border-amber-200">
                                        Començada · <?= (int) $sSummary['read_count'] ?>/<?= (int) $sSummary['total_count'] ?> llegits
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-paper-200 text-ink-700">
                                        Per començar
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-ink-500 mt-1">
                                <?php if (!empty($sSummary['is_completed'])): ?>
                                    Has llegit tots els <?= (int) $sSummary['total_count'] ?> volums registrats d'aquesta saga.
                                <?php elseif ($sTargetBook !== null): ?>
                                    <?php if (!empty($sSummary['reading_book'])): ?>
                                        Ara estàs llegint
                                    <?php elseif (!empty($sSummary['is_started'])): ?>
                                        Per continuar, segueix per
                                    <?php else: ?>
                                        Comença per
                                    <?php endif; ?>
                                    <a href="/llibres/<?= (int) $sTargetBook['id'] ?>" class="font-semibold text-forest-700 hover:underline">
                                        <?= $sTargetNum !== '' ? '#' . e($sTargetNum) . ' ' : '' ?><?= e($sTargetBook['title']) ?>
                                    </a>
                                <?php else: ?>
                                    <?= count($seriesBooks) ?> volums a la teva biblioteca
                                <?php endif; ?>
                            </p>
                        </div>
                        <a href="/?saga=<?= e(rawurlencode($seriesName)) ?>"
                           class="text-xs font-medium text-forest-700 hover:underline shrink-0">
                            Veure a la prestatgeria →
                        </a>
                    </div>

                    <ol class="space-y-1.5">
                        <?php foreach ($seriesBooks as $sb): ?>
                            <?php
                            $sbId = (int) $sb['id'];
                            $isCurrentVol = ($sbId === (int) $book['id']);
                            $isNextVol = (empty($sSummary['reading_book_id']) && $sSummary['next_book_id'] === $sbId);
                            $sbStatus = BOOK_STATUSES[(string) ($sb['status'] ?? 'PER_LLEGIR')] ?? BOOK_STATUSES['PER_LLEGIR'];
                            $sbVolNum = formatSeriesNumber($sb['series_number'] !== null ? (float) $sb['series_number'] : null);
                            ?>
                            <li>
                                <a href="/llibres/<?= $sbId ?>"
                                   class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl border transition-colors <?= $isCurrentVol ? 'bg-forest-50 border-forest-200 font-semibold' : 'bg-paper-100/70 border-paper-300/70 hover:border-forest-500' ?>">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold shrink-0 <?= $isCurrentVol ? 'bg-forest-600 text-paper-50' : 'bg-paper-200 text-ink-700' ?>">
                                            <?= $sbVolNum !== '' ? '#' . e($sbVolNum) : '·' ?>
                                        </span>
                                        <span class="text-sm text-ink-900 truncate"><?= e($sb['title']) ?></span>
                                        <?php if ($isNextVol): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-forest-600 text-paper-50 shrink-0">
                                                <?= !empty($sSummary['is_started']) ? 'Següent' : 'Començar' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <?php if ($sb['rating'] !== null): ?>
                                            <span class="text-xs font-medium text-amberstar-500">★ <?= e(formatRating((float) $sb['rating'])) ?></span>
                                        <?php endif; ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium border <?= e($sbStatus['badge_class']) ?>">
                                            <span class="w-1.5 h-1.5 rounded-full <?= e($sbStatus['dot_class']) ?>"></span>
                                            <span class="hidden sm:inline"><?= e($sbStatus['label']) ?></span>
                                        </span>
                                    </div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endif; ?>

            <!-- Ressenya -->
            <section class="bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl p-5 sm:p-8 shadow-sm">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-paper-200 mb-4">
                    <h2 class="font-serif text-xl sm:text-2xl font-semibold text-ink-900">Ressenya i opinions personals</h2>
                    <div class="flex items-center gap-2 shrink-0">
                        <span id="review-save-status" class="text-xs font-medium text-ink-400" aria-live="polite"></span>
                        <button type="button"
                                id="toggle-review-edit-btn"
                                class="text-xs font-medium text-forest-700 hover:text-forest-600 px-2.5 py-1 rounded-lg hover:bg-forest-50 transition-colors">
                            Editar
                        </button>
                    </div>
                </div>

                <div id="review-display" class="cursor-text rounded-xl -mx-2 px-2 py-1 hover:bg-paper-100/70 transition-colors break-words" title="Clica per escriure o editar">
                    <?php if (trim((string) $book['review']) !== ''): ?>
                        <div class="text-[15px] leading-7 text-ink-700 whitespace-pre-line"><?= e($book['review']) ?></div>
                    <?php else: ?>
                        <p class="text-sm text-ink-400 italic">
                            Encara no has escrit cap ressenya per a aquest llibre. Clica aquí o a «Editar» per anotar les teves impressions.
                        </p>
                    <?php endif; ?>
                </div>

                <form id="review-inline-form" class="hidden space-y-3">
                    <textarea id="review-inline-textarea"
                              rows="6"
                              placeholder="Escriu aquí la teva ressenya personal..."
                              class="w-full px-3.5 sm:px-4 py-3 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 leading-relaxed focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600"><?= e($book['review']) ?></textarea>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] text-ink-400">Es guarda automàticament mentre escrius</span>
                        <button type="submit"
                                id="done-review-edit-btn"
                                class="px-4 py-1.5 rounded-lg text-xs font-medium bg-forest-600 text-paper-50 hover:bg-forest-700 transition-colors shrink-0">
                            Fet
                        </button>
                    </div>
                </form>
            </section>

            <!-- Cites preferides -->
            <section class="bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl p-5 sm:p-8 shadow-sm">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-paper-200 mb-5">
                    <div>
                        <h2 class="font-serif text-xl sm:text-2xl font-semibold text-ink-900">Cites preferides</h2>
                        <p class="text-xs text-ink-400 mt-0.5">Fragments i frases que vols recordar</p>
                    </div>
                    <span id="quotes-count-badge" class="text-xs font-medium px-2.5 py-1 rounded-full bg-paper-200 text-ink-700 shrink-0">
                        <?= count($quotes) ?> <?= count($quotes) === 1 ? 'cita' : 'cites' ?>
                    </span>
                </div>

                <form id="add-quote-form" class="bg-paper-100 border border-paper-300/80 rounded-2xl p-3.5 sm:p-4 mb-5 space-y-3">
                    <label for="new-quote-text" class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                        Afegir una nova cita
                    </label>
                    <textarea id="new-quote-text"
                              rows="2"
                              required
                              placeholder="«Escriu aquí la frase o fragment preferit...»"
                              class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-50 border border-paper-300 rounded-xl text-ink-900 font-serif italic focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600"></textarea>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2">
                            <label for="new-quote-page" class="text-xs text-ink-500">Pàgina (opcional):</label>
                            <input type="number"
                                   id="new-quote-page"
                                   min="1"
                                   max="50000"
                                   placeholder="Ex: 142"
                                   class="w-24 px-3 py-1.5 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-lg text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>

                        <button type="submit"
                                id="add-quote-submit"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                            <span>Guardar cita</span>
                        </button>
                    </div>
                </form>

                <div id="quotes-list" class="space-y-3.5">
                    <?php foreach ($quotes as $quote): ?>
                        <blockquote data-quote-id="<?= (int) $quote['id'] ?>"
                                    class="quote-card bg-paper-100/90 border border-paper-300/80 rounded-2xl pl-8 sm:pl-10 pr-3.5 sm:pr-4 py-3.5 sm:py-4 break-words">
                            <div data-detail-quote-view>
                                <p data-detail-quote-text class="font-serif italic text-base sm:text-[17px] leading-relaxed text-ink-900 whitespace-pre-line"><?= e($quote['text']) ?></p>
                                <div class="mt-2.5 flex items-center justify-between gap-2 text-xs text-ink-400">
                                    <span data-detail-quote-page-wrap>
                                        <?php if ($quote['page'] !== null): ?>
                                            <span class="px-2 py-0.5 rounded-md bg-paper-200 text-ink-700 font-medium">
                                                pàg. <?= (int) $quote['page'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span>Fragment guardat</span>
                                        <?php endif; ?>
                                    </span>

                                    <div class="flex items-center gap-2.5 shrink-0">
                                        <button type="button"
                                                data-edit-detail-quote="<?= (int) $quote['id'] ?>"
                                                class="text-ink-500 hover:text-forest-700 transition-colors font-medium">
                                            Editar
                                        </button>
                                        <button type="button"
                                                data-delete-quote="<?= (int) $quote['id'] ?>"
                                                class="text-ink-400 hover:text-terracotta-600 transition-colors font-medium">
                                            Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <form data-detail-quote-form class="hidden space-y-2.5">
                                <textarea data-detail-quote-input
                                          rows="3"
                                          required
                                          class="w-full px-3 py-2 text-base sm:text-sm bg-paper-50 border border-paper-300 rounded-xl text-ink-900 font-serif italic focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600"><?= e($quote['text']) ?></textarea>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <label class="text-xs text-ink-500">Pàg.:</label>
                                        <input type="number"
                                               data-detail-quote-page-input
                                               min="1"
                                               max="50000"
                                               value="<?= $quote['page'] !== null ? (int) $quote['page'] : '' ?>"
                                               placeholder="Opcional"
                                               class="w-20 px-2.5 py-1 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-lg text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button"
                                                data-cancel-detail-quote
                                                class="px-3 py-1 rounded-lg border border-paper-300 text-xs font-medium text-ink-600 hover:bg-paper-200 transition-colors">
                                            Cancel·lar
                                        </button>
                                        <button type="submit"
                                                class="px-3.5 py-1 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                                            Guardar
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </blockquote>
                    <?php endforeach; ?>
                </div>

                <p id="quotes-empty-msg" class="<?= empty($quotes) ? '' : 'hidden' ?> text-sm text-ink-400 italic text-center py-4">
                    Encara no has guardat cap cita d'aquest llibre.
                </p>
            </section>

            <!-- Historial de lectures i rerelectures -->
            <section id="rereads-section" class="bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl p-5 sm:p-8 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-paper-200 mb-4">
                    <div>
                        <h2 class="font-serif text-xl sm:text-2xl font-semibold text-ink-900">Historial de lectures</h2>
                        <p class="text-xs text-ink-400 mt-0.5">Guarda totes les rerelectures sense perdre dates ni notes anteriors</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                id="start-reread-btn"
                                class="<?= $status === 'LLEGIT' ? '' : 'hidden' ?> inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 shadow-sm transition-colors">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                <path d="M3 3v5h5"/>
                                <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
                                <path d="M16 16h5v5"/>
                            </svg>
                            <span>Tornar a llegir</span>
                        </button>
                        <button type="button"
                                id="toggle-add-session-btn"
                                class="px-3 py-1.5 rounded-xl border border-paper-300 bg-paper-100 text-ink-700 text-xs font-medium hover:bg-paper-200 transition-colors">
                            + Lectura anterior
                        </button>
                    </div>
                </div>

                <!-- Formulari desplegable per afegir manualment una lectura antiga -->
                <form id="add-session-form" class="hidden bg-paper-100 border border-paper-300/80 rounded-2xl p-4 mb-4 space-y-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-500">Afegir lectura anterior</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label for="session-start-date" class="block text-xs text-ink-500 mb-1">Data d'inici</label>
                            <input type="date" id="session-start-date" class="w-full px-3 py-1.5 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-xl text-ink-900">
                        </div>
                        <div>
                            <label for="session-end-date" class="block text-xs text-ink-500 mb-1">Data de finalització</label>
                            <input type="date" id="session-end-date" class="w-full px-3 py-1.5 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-xl text-ink-900">
                        </div>
                        <div>
                            <label for="session-rating" class="block text-xs text-ink-500 mb-1">Nota (opcional)</label>
                            <select id="session-rating" class="w-full px-3 py-1.5 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-xl text-ink-900">
                                <option value="">Sense nota</option>
                                <?php foreach ([5, 4.5, 4, 3.5, 3, 2.5, 2, 1.5, 1, 0.5] as $rOpt): ?>
                                    <option value="<?= e((string) $rOpt) ?>"><?= e(formatRating((float) $rOpt)) ?> ★</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <input type="text"
                           id="session-notes"
                           placeholder="Nota curta opcional (ex: Lectura d'estiu, club de lectura...)"
                           class="w-full px-3 py-2 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-xl text-ink-900">
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" id="cancel-add-session-btn" class="px-3 py-1.5 rounded-lg border border-paper-300 text-xs text-ink-600 hover:bg-paper-200">
                            Cancel·lar
                        </button>
                        <button type="submit" id="save-session-btn" class="px-4 py-1.5 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700">
                            Guardar lectura
                        </button>
                    </div>
                </form>

                <?php if (empty($readingSessions)): ?>
                    <p class="text-sm text-ink-400 italic">
                        <?= $status === 'LLEGIT'
                            ? 'Aquesta és la teva primera lectura registrada. Si algun dia el rellegeixes, clica «Tornar a llegir» per arxivar-la aquí automàticament.'
                            : 'Encara no hi ha lectures anteriors arxivades per a aquest llibre.' ?>
                    </p>
                <?php else: ?>
                    <ol id="reading-sessions-list" class="space-y-2.5">
                        <?php foreach ($readingSessions as $idx => $sess): ?>
                            <li data-session-id="<?= (int) $sess['id'] ?>"
                                class="flex flex-wrap items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl bg-paper-100 border border-paper-300/80 text-xs sm:text-sm">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md bg-paper-200 text-ink-700 text-[11px] font-semibold">
                                            <?= $idx + 1 ?>a lectura
                                        </span>
                                        <span class="text-ink-900 font-medium">
                                            <?php
                                            $sStart = !empty($sess['start_date']) ? formatDateCatalan((string) $sess['start_date']) : '';
                                            $sEnd = !empty($sess['end_date']) ? formatDateCatalan((string) $sess['end_date']) : '';
                                            if ($sStart !== '' && $sEnd !== '') {
                                                echo e($sStart . ' → ' . $sEnd);
                                            } elseif ($sEnd !== '') {
                                                echo 'Acabat el ' . e($sEnd);
                                            } elseif ($sStart !== '') {
                                                echo 'Iniciat el ' . e($sStart);
                                            } else {
                                                echo 'Lectura arxivada';
                                            }
                                            ?>
                                        </span>
                                        <?php if ($sess['rating'] !== null): ?>
                                            <span class="text-xs font-semibold text-amberstar-500">★ <?= e(formatRating((float) $sess['rating'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (trim((string) ($sess['notes'] ?? '')) !== ''): ?>
                                        <p class="text-xs text-ink-500 mt-1"><?= e($sess['notes']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <button type="button"
                                        data-delete-session="<?= (int) $sess['id'] ?>"
                                        class="text-xs text-ink-400 hover:text-terracotta-600 font-medium shrink-0">
                                    Eliminar
                                </button>
                            </li>
                        <?php endforeach; ?>

                        <!-- Entrada informativa de la lectura actual -->
                        <li class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-forest-50/70 border border-forest-200 text-xs sm:text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-forest-600 text-paper-50 text-[11px] font-semibold">
                                    <?= count($readingSessions) + 1 ?>a lectura (actual)
                                </span>
                                <span class="text-ink-900 font-medium"><?= e($statusMeta['label']) ?></span>
                                <?php if (!empty($book['end_date'])): ?>
                                    <span class="text-ink-500">· <?= e(formatDateCatalan((string) $book['end_date'])) ?></span>
                                <?php elseif (!empty($book['start_date'])): ?>
                                    <span class="text-ink-500">· des del <?= e(formatDateCatalan((string) $book['start_date'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </li>
                    </ol>
                <?php endif; ?>
            </section>

            <!-- Sensacions / Notes lliures -->
            <section class="journal-notebook border border-paper-300/90 rounded-2xl sm:rounded-3xl p-5 sm:p-8 shadow-sm">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-paper-300/70 mb-4">
                    <h2 class="font-serif text-xl sm:text-2xl font-semibold text-ink-900">Sensacions i notes lliures</h2>
                    <div class="flex items-center gap-2 shrink-0">
                        <span id="notes-save-status" class="text-xs font-medium text-ink-400" aria-live="polite"></span>
                        <button type="button"
                                id="toggle-notes-edit-btn"
                                class="text-xs font-medium text-forest-700 hover:text-forest-600 px-2.5 py-1 rounded-lg hover:bg-forest-50 transition-colors">
                            Editar
                        </button>
                    </div>
                </div>

                <div id="notes-display" class="cursor-text rounded-xl -mx-2 px-2 py-1 hover:bg-paper-50/70 transition-colors break-words" title="Clica per escriure o editar">
                    <?php if (trim((string) $book['notes']) !== ''): ?>
                        <div class="text-[15px] leading-8 text-ink-700 whitespace-pre-line"><?= e($book['notes']) ?></div>
                    <?php else: ?>
                        <p class="text-sm text-ink-400 italic leading-8">
                            Espai obert per a apunts ràpids, emocions, context de lectura o reflexions lliures. Clica aquí per començar a escriure.
                        </p>
                    <?php endif; ?>
                </div>

                <form id="notes-inline-form" class="hidden space-y-3">
                    <textarea id="notes-inline-textarea"
                              rows="5"
                              placeholder="Anota aquí les teves sensacions i notes lliures..."
                              class="w-full px-3.5 sm:px-4 py-3 text-base sm:text-sm bg-paper-50 border border-paper-300 rounded-xl text-ink-900 leading-relaxed focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600"><?= e($book['notes']) ?></textarea>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] text-ink-400">Es guarda automàticament mentre escrius</span>
                        <button type="submit"
                                id="done-notes-edit-btn"
                                class="px-4 py-1.5 rounded-lg text-xs font-medium bg-forest-600 text-paper-50 hover:bg-forest-700 transition-colors shrink-0">
                            Fet
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>

<!-- Modal de confirmació per eliminar el llibre -->
<div id="delete-modal"
     class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/45 backdrop-blur-[2px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="delete-modal-title">
    <div class="bg-paper-50 border border-paper-300 rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="w-11 h-11 rounded-xl bg-terracotta-50 text-terracotta-600 flex items-center justify-center mb-4">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                <line x1="12" x2="12" y1="9" y2="13"/>
                <line x1="12" x2="12.01" y1="17" y2="17"/>
            </svg>
        </div>

        <h3 id="delete-modal-title" class="font-serif text-xl font-semibold text-ink-900">
            Moure aquest llibre a la paperera?
        </h3>
        <p class="text-sm text-ink-500 mt-2 leading-relaxed">
            «<strong class="text-ink-900"><?= e($book['title']) ?></strong>» desapareixerà de la prestatgeria, però <strong>no es perdran ni la ressenya ni les cites</strong>: el podràs restaurar en qualsevol moment des de la secció <a href="/copies" class="text-forest-700 underline">Còpies</a>.
        </p>

        <div class="mt-6 flex items-center justify-end gap-2.5">
            <button type="button"
                    id="cancel-delete-btn"
                    class="px-4 py-2 rounded-xl border border-paper-300 text-sm font-medium text-ink-700 hover:bg-paper-200 transition-colors">
                Cancel·lar
            </button>
            <button type="button"
                    id="confirm-delete-btn"
                    class="px-4 py-2 rounded-xl bg-terracotta-600 text-paper-50 text-sm font-medium hover:bg-terracotta-700 transition-colors">
                Sí, moure a la paperera
            </button>
        </div>
    </div>
</div>
