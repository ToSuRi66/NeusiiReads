<?php
/**
 * Vista dedicada de la Biblioteca de casa (`/casa`).
 * Rep `$ownedBooks`, `$unownedBooks`, `$locations`, `$series` i `$inventoryStats` des de `HomeLibraryController::index()`.
 */

declare(strict_types=1);

$stats = $inventoryStats;
?>

<div id="home-library-page" class="space-y-6">
    <!-- Capçalera -->
    <section class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-[11px] sm:text-xs uppercase tracking-[0.2em] text-forest-600 font-semibold mb-1">
                Inventari personal
            </p>
            <h1 class="font-serif text-2xl sm:text-4xl font-semibold text-ink-900 tracking-tight">
                Biblioteca de casa
            </h1>
            <p class="text-xs sm:text-sm text-ink-500 mt-1 max-w-xl">
                Recompte separat de tots els llibres que tens en propietat a casa (llegits o pendents), organitzats per ubicació i préstecs.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button"
                    data-open-roulette="owned_unread"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-forest-200 bg-forest-50 text-forest-700 text-xs sm:text-sm font-semibold hover:bg-forest-100 shadow-sm transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="12" height="12" x="2" y="10" rx="2" ry="2"/>
                    <path d="m17.92 14 3.5-3.5a2.24 2.24 0 0 0 0-3l-5-4.92a2.24 2.24 0 0 0-3 0L10 6"/>
                    <path d="M6 18h.01"/>
                    <path d="M10 14h.01"/>
                    <path d="M15 6h.01"/>
                    <path d="M18 9h.01"/>
                </svg>
                <span>Què llegeixo?</span>
            </button>

            <?php if (!empty($unownedBooks)): ?>
                <button type="button"
                        id="toggle-existing-picker-btn"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-paper-300 bg-paper-50 text-ink-700 text-xs sm:text-sm font-medium hover:bg-paper-200 transition-colors">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                    <span>Marcar llibres ja registrats (<?= count($unownedBooks) ?>)</span>
                </button>
            <?php endif; ?>

            <a href="/llibres/nou?casa=1"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-forest-600 text-paper-50 text-xs sm:text-sm font-medium hover:bg-forest-700 shadow-sm transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                <span>Afegir llibre a casa</span>
            </a>
        </div>
    </section>

    <!-- Selector ràpid per marcar diversos o tots els llibres existents del diari com a "A casa" -->
    <?php if (!empty($unownedBooks)): ?>
        <section id="existing-books-picker" class="hidden bg-paper-50 border border-forest-200 rounded-2xl p-4 sm:p-5 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-paper-200">
                <div>
                    <h2 class="font-serif text-lg font-semibold text-ink-900">Quins d'aquests llibres tens a casa?</h2>
                    <p class="text-xs text-ink-500">Marca'n diversos o selecciona'ls tots d'una tirada per afegir-los alhora.</p>
                </div>
                <button type="button" id="close-existing-picker-btn" class="text-xs font-medium text-ink-500 hover:text-ink-900 px-2.5 py-1 rounded-lg hover:bg-paper-200">
                    Tancar
                </button>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                <input type="search"
                       id="existing-picker-search"
                       placeholder="Filtrar llibres del diari per títol o autor..."
                       class="flex-1 px-3.5 py-2 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button"
                            id="picker-select-all-btn"
                            class="px-3 py-2 rounded-xl border border-paper-300 bg-paper-100 text-xs font-medium text-forest-700 hover:bg-forest-50 transition-colors">
                        Seleccionar tots
                    </button>
                    <button type="button"
                            id="picker-clear-all-btn"
                            class="px-3 py-2 rounded-xl border border-paper-300 bg-paper-100 text-xs font-medium text-ink-500 hover:bg-paper-200 transition-colors">
                        Desmarcar
                    </button>
                </div>
            </div>

            <div id="existing-picker-list" class="max-h-72 overflow-y-auto divide-y divide-paper-200 rounded-xl border border-paper-200 bg-paper-100/40 px-3">
                <?php foreach ($unownedBooks as $ub): ?>
                    <?php
                    $ubId = (int) $ub['id'];
                    $ubStatus = BOOK_STATUSES[(string) ($ub['status'] ?? 'PER_LLEGIR')] ?? BOOK_STATUSES['PER_LLEGIR'];
                    ?>
                    <label data-picker-row
                           data-search="<?= e(mb_strtolower($ub['title'] . ' ' . $ub['author'], 'UTF-8')) ?>"
                           class="py-2.5 flex items-center justify-between gap-3 cursor-pointer hover:bg-forest-50/40 -mx-3 px-3 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <input type="checkbox"
                                   data-picker-checkbox
                                   value="<?= $ubId ?>"
                                   class="w-4 h-4 rounded accent-forest-600 shrink-0 cursor-pointer">
                            <div class="min-w-0">
                                <p class="font-serif text-sm font-semibold text-ink-900 truncate"><?= e($ub['title']) ?></p>
                                <p class="text-xs text-ink-500 truncate">
                                    <?= e($ub['author']) ?> · <span><?= e($ubStatus['label']) ?></span>
                                </p>
                            </div>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium border <?= e($ubStatus['badge_class']) ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= e($ubStatus['dot_class']) ?>"></span>
                            <?= e($ubStatus['label']) ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="pt-2 border-t border-paper-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <input type="text"
                       id="bulk-owned-location"
                       list="inv-locations-datalist"
                       placeholder="Ubicació opcional per als seleccionats (ex: Menjador)"
                       class="flex-1 px-3 py-2 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                <button type="button"
                        id="bulk-owned-submit-btn"
                        disabled
                        class="px-4 py-2 rounded-xl bg-forest-600 text-paper-50 text-xs sm:text-sm font-medium hover:bg-forest-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-sm transition-colors shrink-0">
                    Afegir seleccionats (0)
                </button>
            </div>
        </section>
    <?php endif; ?>

    <!-- Targetes de resum de la biblioteca de casa -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
        <div class="stat-card-cyan bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm">
            <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-ink-400 block">Total a casa</span>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900 mt-1"><?= (int) $stats['total_owned'] ?></p>
            <p class="text-[11px] sm:text-xs text-ink-400 mt-0.5">Llibres en propietat</p>
        </div>

        <div class="stat-card-violet bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm">
            <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-ink-400 block">Llegits de casa</span>
            <div class="flex items-baseline gap-1.5 mt-1">
                <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900"><?= (int) $stats['owned_read'] ?></p>
                <?php if ((int) $stats['total_owned'] > 0): ?>
                    <span class="text-xs font-semibold text-forest-700">(<?= (int) $stats['read_percent'] ?>%)</span>
                <?php endif; ?>
            </div>
            <p class="text-[11px] sm:text-xs text-ink-400 mt-0.5">Ja completats</p>
        </div>

        <div class="stat-card-amber bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm">
            <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-ink-400 block">Pendents a casa</span>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900 mt-1"><?= (int) $stats['owned_unread'] ?></p>
            <p class="text-[11px] sm:text-xs text-ink-400 mt-0.5">Esperant a la prestatgeria</p>
        </div>

        <div class="stat-card-coral bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm">
            <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-ink-400 block">Préstecs</span>
            <div class="flex items-baseline gap-2 mt-1 flex-wrap">
                <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900"><?= (int) $stats['owned_lent'] ?></p>
                <span class="text-xs text-ink-500">deixats</span>
                <?php if ((int) ($stats['borrowed_count'] ?? 0) > 0): ?>
                    <span class="text-xs font-semibold text-violet-600 dark:text-violet-300">
                        · <?= (int) $stats['borrowed_count'] ?> rebuts
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-[11px] sm:text-xs text-ink-400 mt-0.5">Deixats i rebuts en préstec</p>
        </div>
    </section>

    <?php if (empty($ownedBooks) && empty($borrowedBooks)): ?>
        <section class="bg-paper-50 border border-dashed border-paper-400 rounded-3xl p-10 sm:p-14 text-center max-w-2xl mx-auto">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-forest-50 text-forest-600 flex items-center justify-center mb-4">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
            </div>
            <h2 class="font-serif text-2xl font-semibold text-ink-900">Encara no has marcat cap llibre a casa</h2>
            <p class="text-sm text-ink-500 mt-2 max-w-md mx-auto">
                Afegeix llibres nous directament a la biblioteca de casa o marca en un clic quins dels llibres que ja tens al diari són teus.
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5">
                <a href="/llibres/nou?casa=1"
                   class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-forest-600 text-paper-50 text-sm font-medium hover:bg-forest-700 shadow-sm transition-colors">
                    Afegir llibre a casa
                </a>
                <?php if (!empty($unownedBooks)): ?>
                    <button type="button"
                            id="empty-open-picker-btn"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-paper-300 bg-paper-100 text-ink-900 text-sm font-medium hover:bg-paper-200 transition-colors">
                        Marcar dels <?= count($unownedBooks) ?> llibres del diari
                    </button>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <!-- Barra de filtres de l'inventari -->
        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm" aria-label="Filtres de la biblioteca de casa">
            <div class="flex items-center gap-2 pb-3.5 border-b border-paper-200 overflow-x-auto no-scrollbar sm:flex-wrap" role="tablist">
                <button type="button" data-inv-tab="ALL"
                        class="inv-tab shrink-0 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors bg-forest-600 text-paper-50 border-forest-600">
                    Tots (<?= (int) $stats['total_owned'] ?>)
                </button>
                <button type="button" data-inv-tab="UNREAD"
                        class="inv-tab shrink-0 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200">
                    Pendents (<?= (int) $stats['owned_unread'] ?>)
                </button>
                <button type="button" data-inv-tab="READ"
                        class="inv-tab shrink-0 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200">
                    Llegits (<?= (int) $stats['owned_read'] ?>)
                </button>
                <button type="button" data-inv-tab="READING"
                        class="inv-tab shrink-0 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200">
                    Llegint (<?= (int) $stats['owned_reading'] ?>)
                </button>
                <button type="button" data-inv-tab="LENT"
                        class="inv-tab shrink-0 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200">
                    Deixats (<?= (int) $stats['owned_lent'] ?>)
                </button>
                <button type="button" data-inv-tab="BORROWED"
                        class="inv-tab shrink-0 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200">
                    Me l'han prestat (<?= (int) ($stats['borrowed_count'] ?? 0) ?>)
                </button>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 pt-3.5">
                <div class="col-span-2 lg:col-span-5 relative">
                    <label for="inv-search" class="sr-only">Cerca a la biblioteca de casa</label>
                    <svg class="w-4 h-4 text-ink-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search"
                           id="inv-search"
                           placeholder="Cerca títol, autor, saga, prestatge o prestat a..."
                           class="w-full pl-10 pr-4 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                </div>

                <div class="col-span-1 lg:col-span-3">
                    <label for="inv-location" class="sr-only">Filtrar per ubicació</label>
                    <select id="inv-location"
                            class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        <option value="">Totes les ubicacions</option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= e(mb_strtolower($loc, 'UTF-8')) ?>"><?= e($loc) ?></option>
                        <?php endforeach; ?>
                        <option value="__NONE__">Sense ubicació</option>
                    </select>
                </div>

                <div class="col-span-1 lg:col-span-2">
                    <label for="inv-format" class="sr-only">Filtrar per format</label>
                    <select id="inv-format"
                            class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        <option value="">Tots els formats</option>
                        <?php foreach (BOOK_FORMATS as $fKey => $fLabel): ?>
                            <option value="<?= e($fKey) ?>"><?= e($fLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-span-2 lg:col-span-2">
                    <label for="inv-sort" class="sr-only">Ordenar inventari</label>
                    <select id="inv-sort"
                            class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        <option value="title">Títol (A–Z)</option>
                        <option value="author">Autor (A–Z)</option>
                        <option value="location">Ubicació</option>
                        <option value="series">Saga i volum</option>
                        <option value="recent">Més recents</option>
                    </select>
                </div>
            </div>
        </section>

        <!-- Datalist compartit d'ubicacions -->
        <datalist id="inv-locations-datalist">
            <?php foreach ($locations as $loc): ?>
                <option value="<?= e($loc) ?>"></option>
            <?php endforeach; ?>
        </datalist>

        <!-- Llista de llibres de casa -->
        <section id="inv-books-list" class="space-y-3">
            <?php foreach ($ownedBooks as $book): ?>
                <?php
                $id = (int) $book['id'];
                $status = (string) ($book['status'] ?? 'PER_LLEGIR');
                $statusMeta = BOOK_STATUSES[$status] ?? BOOK_STATUSES['PER_LLEGIR'];
                $format = (string) ($book['format'] ?? 'PAPER');
                $formatLabel = BOOK_FORMATS[$format] ?? 'Paper';
                $coverUrl = $book['cover_url'] !== null ? (string) $book['cover_url'] : '';
                $loc = trim((string) ($book['shelf_location'] ?? ''));
                $lentTo = trim((string) ($book['lent_to'] ?? ''));
                $seriesName = trim((string) ($book['series_name'] ?? ''));
                $seriesNum = isset($book['series_number']) && $book['series_number'] !== null ? (float) $book['series_number'] : null;
                $seriesLabel = formatSeriesLabel($seriesName, $seriesNum);
                ?>
                <article data-inv-card
                         data-id="<?= $id ?>"
                         data-owned="1"
                         data-borrowed="0"
                         data-status="<?= e($status) ?>"
                         data-format="<?= e($format) ?>"
                         data-title="<?= e(mb_strtolower($book['title'], 'UTF-8')) ?>"
                         data-author="<?= e(mb_strtolower($book['author'], 'UTF-8')) ?>"
                         data-series="<?= e(mb_strtolower($seriesName, 'UTF-8')) ?>"
                         data-series-number="<?= $seriesNum !== null ? e((string) $seriesNum) : '' ?>"
                         data-location="<?= e(mb_strtolower($loc, 'UTF-8')) ?>"
                         data-lent-to="<?= e(mb_strtolower($lentTo, 'UTF-8')) ?>"
                         data-updated-at="<?= e((string) $book['updated_at']) ?>"
                         class="bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-4 shadow-sm hover:border-forest-500/70 transition-colors">
                    <div class="flex items-start gap-3.5">
                        <a href="/llibres/<?= $id ?>"
                           class="w-12 h-[72px] rounded-lg overflow-hidden bg-paper-200 book-cover-frame shrink-0 shadow-sm">
                            <?php if ($coverUrl !== ''): ?>
                                <img src="<?= e($coverUrl) ?>" alt="<?= e($book['title']) ?>" loading="lazy" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-forest-700 to-forest-600"></div>
                            <?php endif; ?>
                        </a>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <?php if ($seriesLabel !== ''): ?>
                                        <p class="text-[11px] font-medium text-forest-700 truncate"><?= e($seriesLabel) ?></p>
                                    <?php endif; ?>
                                    <a href="/llibres/<?= $id ?>"
                                       class="font-serif text-base sm:text-lg font-semibold text-ink-900 hover:text-forest-700 transition-colors leading-snug block truncate">
                                        <?= e($book['title']) ?>
                                    </a>
                                    <p class="text-xs text-ink-500 truncate"><?= e($book['author']) ?> · <?= e($formatLabel) ?></p>
                                </div>

                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border shrink-0 <?= e($statusMeta['badge_class']) ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= e($statusMeta['dot_class']) ?>"></span>
                                    <?= e($statusMeta['label']) ?>
                                </span>
                            </div>

                            <!-- Etiquetes d'ubicació i préstec + accions -->
                            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                    <span data-inv-loc-badge class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-paper-200/80 text-ink-700 font-medium">
                                        <svg class="w-3 h-3 text-ink-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                                            <circle cx="12" cy="10" r="3"/>
                                        </svg>
                                        <span data-inv-loc-text><?= $loc !== '' ? e($loc) : 'Sense ubicació' ?></span>
                                    </span>

                                    <span data-inv-lent-badge class="<?= $lentTo !== '' ? 'inline-flex' : 'hidden' ?> items-center gap-1 px-2.5 py-0.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-medium">
                                        <span>Prestat a: <strong data-inv-lent-text><?= e($lentTo) ?></strong></span>
                                        <button type="button" data-inv-return="<?= $id ?>" class="ml-1 underline hover:text-ink-900">Tornat</button>
                                    </span>
                                </div>

                                <div class="flex items-center gap-2 text-xs shrink-0">
                                    <button type="button" data-inv-toggle-edit class="text-forest-700 hover:underline font-medium">
                                        Ubicació / Préstec
                                    </button>
                                    <span class="text-paper-300">·</span>
                                    <button type="button" data-inv-remove-owned="<?= $id ?>" class="text-ink-400 hover:text-terracotta-600 font-medium">
                                        Treure de casa
                                    </button>
                                </div>
                            </div>

                            <!-- Mini formulari inline d'ubicació i préstec -->
                            <form data-inv-edit-form class="hidden mt-3 pt-3 border-t border-paper-200 flex flex-wrap items-center gap-2">
                                <input type="text"
                                       data-inv-loc-input
                                       list="inv-locations-datalist"
                                       value="<?= e($loc) ?>"
                                       placeholder="Ubicació (ex: Menjador · Prestatge 2)"
                                       class="flex-1 min-w-[160px] px-3 py-1.5 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                                <input type="text"
                                       data-inv-lent-input
                                       value="<?= e($lentTo) ?>"
                                       placeholder="Prestat a... (buit si és a casa)"
                                       class="flex-1 min-w-[160px] px-3 py-1.5 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700">
                                    Guardar
                                </button>
                                <button type="button" data-inv-cancel-edit class="px-2.5 py-1.5 rounded-xl border border-paper-300 text-xs text-ink-500 hover:bg-paper-200">
                                    Cancel·lar
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

            <!-- Llibres rebuts en préstec (visibles a la pestanya "Me l'han prestat") -->
            <?php foreach (($borrowedBooks ?? []) as $bBook): ?>
                <?php
                $id = (int) $bBook['id'];
                $status = (string) ($bBook['status'] ?? 'PER_LLEGIR');
                $statusMeta = BOOK_STATUSES[$status] ?? BOOK_STATUSES['PER_LLEGIR'];
                $format = (string) ($bBook['format'] ?? 'PAPER');
                $formatLabel = BOOK_FORMATS[$format] ?? 'Paper';
                $coverUrl = $bBook['cover_url'] !== null ? (string) $bBook['cover_url'] : '';
                $borrowedFrom = trim((string) ($bBook['borrowed_from'] ?? ''));
                $seriesName = trim((string) ($bBook['series_name'] ?? ''));
                $seriesNum = isset($bBook['series_number']) && $bBook['series_number'] !== null ? (float) $bBook['series_number'] : null;
                $seriesLabel = formatSeriesLabel($seriesName, $seriesNum);
                ?>
                <article data-inv-card
                         data-id="<?= $id ?>"
                         data-owned="0"
                         data-borrowed="1"
                         data-status="<?= e($status) ?>"
                         data-format="<?= e($format) ?>"
                         data-title="<?= e(mb_strtolower($bBook['title'], 'UTF-8')) ?>"
                         data-author="<?= e(mb_strtolower($bBook['author'], 'UTF-8')) ?>"
                         data-series="<?= e(mb_strtolower($seriesName, 'UTF-8')) ?>"
                         data-series-number="<?= $seriesNum !== null ? e((string) $seriesNum) : '' ?>"
                         data-location=""
                         data-lent-to="<?= e(mb_strtolower($borrowedFrom, 'UTF-8')) ?>"
                         data-updated-at="<?= e((string) $bBook['updated_at']) ?>"
                         class="<?= empty($ownedBooks) ? '' : 'hidden' ?> bg-paper-50 border border-violet-300/80 dark:border-violet-500/40 rounded-2xl p-3.5 sm:p-4 shadow-sm transition-colors">
                    <div class="flex items-start gap-3.5">
                        <a href="/llibres/<?= $id ?>"
                           class="w-12 h-[72px] rounded-lg overflow-hidden bg-paper-200 book-cover-frame shrink-0 shadow-sm">
                            <?php if ($coverUrl !== ''): ?>
                                <img src="<?= e($coverUrl) ?>" alt="<?= e($bBook['title']) ?>" loading="lazy" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-forest-700 to-forest-600"></div>
                            <?php endif; ?>
                        </a>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <?php if ($seriesLabel !== ''): ?>
                                        <p class="text-[11px] font-medium text-forest-700 truncate"><?= e($seriesLabel) ?></p>
                                    <?php endif; ?>
                                    <a href="/llibres/<?= $id ?>"
                                       class="font-serif text-base sm:text-lg font-semibold text-ink-900 hover:text-forest-700 transition-colors leading-snug block truncate">
                                        <?= e($bBook['title']) ?>
                                    </a>
                                    <p class="text-xs text-ink-500 truncate"><?= e($bBook['author']) ?> · <?= e($formatLabel) ?></p>
                                </div>

                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border shrink-0 <?= e($statusMeta['badge_class']) ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= e($statusMeta['dot_class']) ?>"></span>
                                    <?= e($statusMeta['label']) ?>
                                </span>
                            </div>

                            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-violet-500/15 text-violet-700 dark:text-violet-300 text-xs font-medium">
                                    <span>Prestat per: <strong><?= e($borrowedFrom) ?></strong></span>
                                </span>

                                <button type="button"
                                        data-inv-return-borrowed="<?= $id ?>"
                                        class="px-3 py-1 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors shrink-0">
                                    Ja l'he tornat ✓
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <section id="inv-empty-filtered" class="hidden bg-paper-50 border border-paper-300 rounded-2xl p-10 text-center max-w-lg mx-auto">
            <p class="font-serif text-xl font-medium text-ink-900">Cap llibre de casa coincideix amb aquest filtre</p>
            <button type="button" id="inv-reset-btn" class="mt-3 px-4 py-2 rounded-xl bg-paper-200 text-ink-900 text-xs font-medium hover:bg-paper-300">
                Mostrar tots els llibres de casa
            </button>
        </section>
    <?php endif; ?>
</div>
