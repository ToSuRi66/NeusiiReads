<?php
/**
 * Vista de la prestatgeria principal (`app/Views/books/index.php`).
 * Rep `$books` i `$stats` des de `BookController::index()`.
 */

declare(strict_types=1);
?>

<!-- Capçalera de la prestatgeria i estadístiques -->
<section class="mb-6 sm:mb-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-2.5 sm:gap-4 mb-4 sm:mb-6">
        <div>
            <p class="text-[11px] sm:text-xs uppercase tracking-[0.2em] text-forest-600 font-semibold mb-1">La teva biblioteca</p>
            <h1 class="font-serif text-2xl sm:text-4xl font-semibold text-ink-900 tracking-tight">
                Prestatgeria de lectura
            </h1>
        </div>
        <div class="flex items-center gap-2.5 self-start md:self-end">
            <button type="button"
                    data-open-roulette="to_read"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-forest-200 bg-forest-50 text-forest-700 text-xs sm:text-sm font-semibold hover:bg-forest-100 shadow-sm transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="12" height="12" x="2" y="10" rx="2" ry="2"/>
                    <path d="m17.92 14 3.5-3.5a2.24 2.24 0 0 0 0-3l-5-4.92a2.24 2.24 0 0 0-3 0L10 6"/>
                    <path d="M6 18h.01"/>
                    <path d="M10 14h.01"/>
                    <path d="M15 6h.01"/>
                    <path d="M18 9h.01"/>
                </svg>
                <span>Què llegeixo ara?</span>
            </button>
        </div>
    </div>

    <!-- Targetes de resum estadístic -->
    <?php
    $readThisYear = (int) $stats['read_this_year'];
    $currentYear = (int) $stats['current_year'];
    $goalTarget = isset($annualGoal) && is_int($annualGoal) && $annualGoal > 0 ? $annualGoal : null;
    $goalPercent = $goalTarget !== null ? min(100, (int) round(($readThisYear / $goalTarget) * 100)) : 0;
    ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
        <div class="stat-card-cyan bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm"
             id="annual-goal-card"
             data-goal-year="<?= $currentYear ?>"
             data-read-count="<?= $readThisYear ?>"
             data-goal-target="<?= $goalTarget !== null ? $goalTarget : '' ?>">
            <div class="flex items-center justify-between gap-1 text-ink-400 mb-1.5 sm:mb-2">
                <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider truncate">Llegits el <?= e($currentYear) ?></span>
                <button type="button"
                        id="edit-goal-btn"
                        class="text-[11px] font-medium text-forest-700 hover:text-forest-600 underline underline-offset-2 shrink-0"
                        title="Configurar repte anual de lectura">
                    <?= $goalTarget !== null ? 'Repte' : '+ Repte' ?>
                </button>
            </div>
            <div class="flex items-baseline gap-1.5">
                <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900"><?= $readThisYear ?></p>
                <span id="goal-target-inline" class="<?= $goalTarget !== null ? '' : 'hidden' ?> text-sm font-medium text-ink-400">
                    / <?= $goalTarget !== null ? $goalTarget : '' ?>
                </span>
            </div>

            <div id="goal-progress-wrap" class="<?= $goalTarget !== null ? '' : 'hidden' ?> mt-2">
                <div class="w-full h-1.5 rounded-full bg-paper-200 overflow-hidden">
                    <div id="goal-progress-bar"
                         class="h-full rounded-full bg-forest-600 transition-all duration-300"
                         style="width: <?= $goalPercent ?>%"></div>
                </div>
                <p id="goal-progress-label" class="text-[11px] text-ink-400 mt-1">
                    <?php if ($goalTarget !== null): ?>
                        <?= $readThisYear >= $goalTarget ? 'Repte aconseguit! (' . $goalPercent . '%)' : $goalPercent . '% del repte anual' ?>
                    <?php endif; ?>
                </p>
            </div>
            <p id="goal-empty-subtitle" class="<?= $goalTarget !== null ? 'hidden' : '' ?> text-[11px] sm:text-xs text-ink-400 mt-0.5 sm:mt-1">
                Llibres acabats enguany
            </p>

            <form id="goal-inline-form" class="hidden mt-2.5 flex items-center gap-1.5">
                <input type="number"
                       id="goal-target-input"
                       min="1"
                       max="1000"
                       value="<?= $goalTarget !== null ? $goalTarget : '' ?>"
                       placeholder="Ex: 24"
                       aria-label="Objectiu de llibres per al <?= $currentYear ?>"
                       class="w-20 px-2.5 py-1 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-lg text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                <button type="submit"
                        class="px-2.5 py-1 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                    OK
                </button>
                <button type="button"
                        id="cancel-goal-btn"
                        class="px-1.5 py-1 text-xs text-ink-400 hover:text-ink-700">
                    ×
                </button>
            </form>
        </div>

        <div class="stat-card-violet bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm">
            <div class="flex items-center justify-between gap-1 text-ink-400 mb-1.5 sm:mb-2">
                <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider truncate">Pàgines</span>
                <svg class="w-4 h-4 text-violet-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                </svg>
            </div>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900">
                <?= e(number_format((int) $stats['total_pages_read'], 0, ',', '.')) ?>
            </p>
            <p class="text-[11px] sm:text-xs text-ink-400 mt-0.5 sm:mt-1">Dels llibres llegits</p>
        </div>

        <div class="stat-card-coral bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm">
            <div class="flex items-center justify-between gap-1 text-ink-400 mb-1.5 sm:mb-2">
                <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider truncate">En curs</span>
                <svg class="w-4 h-4 text-terracotta-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                </svg>
            </div>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900"><?= (int) $stats['currently_reading'] ?></p>
            <p class="text-[11px] sm:text-xs text-ink-400 mt-0.5 sm:mt-1">Llegint ara mateix</p>
        </div>

        <div class="stat-card-amber bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm">
            <div class="flex items-center justify-between gap-1 text-ink-400 mb-1.5 sm:mb-2">
                <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider truncate">Total</span>
                <svg class="w-4 h-4 text-amberstar-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>
            </div>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900"><?= (int) $stats['total_books'] ?></p>
            <p class="text-[11px] sm:text-xs text-ink-400 mt-0.5 sm:mt-1">Títols registrats</p>
        </div>
    </div>
</section>

<!-- Recordatori discret de còpia externa (.zip) si fa més de 30 dies -->
<?php if (!empty($backupStatus['is_overdue'])): ?>
    <section id="backup-reminder-banner"
             class="hidden mb-5 bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs sm:text-sm">
        <div class="flex items-start sm:items-center gap-2.5 min-w-0">
            <span class="w-7 h-7 rounded-lg bg-amberstar-500/15 text-amberstar-500 inline-flex items-center justify-center shrink-0 mt-0.5 sm:mt-0" aria-hidden="true">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                    <line x1="12" x2="12" y1="8" y2="12"/>
                    <line x1="12" x2="12.01" y1="16" y2="16"/>
                </svg>
            </span>
            <p class="text-amber-900 leading-snug">
                <?php if (!empty($backupStatus['never_exported'])): ?>
                    <strong>Consell de seguretat:</strong> encara no has descarregat cap còpia externa <code>.zip</code> per guardar-la al núvol o a un USB.
                <?php else: ?>
                    <strong>Recordatori de còpia:</strong> fa <strong><?= (int) $backupStatus['days_since'] ?> dies</strong> que no descarregues una còpia externa <code>.zip</code> (darrera: <?= e((string) $backupStatus['last_export_human']) ?>).
                <?php endif; ?>
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
            <a href="/copies/descarregar-zip"
               id="backup-reminder-download"
               class="px-3 py-1.5 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                Descarregar .zip
            </a>
            <button type="button"
                    id="backup-reminder-dismiss"
                    title="Recordar-m'ho d'aquí a 7 dies"
                    aria-label="Tancar recordatori"
                    class="w-7 h-7 rounded-lg text-amber-900/70 hover:text-amber-900 hover:bg-paper-50/40 inline-flex items-center justify-center transition-colors">
                ×
            </button>
        </div>
    </section>
<?php endif; ?>

<!-- Cita aleatòria del diari (quan hi ha almenys una cita guardada) -->
<?php if (!empty($randomQuote)): ?>
    <?php
    $rqId = (int) $randomQuote['id'];
    $rqBookId = (int) $randomQuote['book_id'];
    $rqPage = $randomQuote['page'] !== null ? (int) $randomQuote['page'] : null;
    ?>
    <section id="random-quote-card"
             data-quote-id="<?= $rqId ?>"
             class="quote-card random-quote-banner mb-5 sm:mb-6 bg-paper-50 border border-paper-300/90 rounded-2xl pl-9 sm:pl-11 pr-4 sm:pr-5 py-3.5 sm:py-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="min-w-0 flex-1">
            <p id="random-quote-text" class="font-serif italic text-sm sm:text-base text-ink-900 leading-relaxed line-clamp-2">
                <?= e($randomQuote['text']) ?>
            </p>
            <p id="random-quote-source" class="text-xs text-ink-500 mt-1 truncate">
                <a href="/llibres/<?= $rqBookId ?>" class="font-medium text-forest-700 hover:underline"><?= e($randomQuote['book_title']) ?></a>
                <span>· <?= e($randomQuote['book_author']) ?></span>
                <?php if ($rqPage !== null): ?>
                    <span class="text-ink-400">(pàg. <?= $rqPage ?>)</span>
                <?php endif; ?>
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
            <?php if (($totalQuotesCount ?? 0) > 1): ?>
                <button type="button"
                        id="random-quote-refresh-btn"
                        title="Mostrar una altra cita aleatòria"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-paper-300 bg-paper-100 text-xs font-medium text-ink-700 hover:bg-paper-200 transition-colors">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                        <path d="M3 3v5h5"/>
                        <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
                        <path d="M16 16h5v5"/>
                    </svg>
                    <span>Altra</span>
                </button>
            <?php endif; ?>
            <a href="/cites"
               class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-forest-700 hover:bg-forest-50 transition-colors">
                Totes (<?= (int) ($totalQuotesCount ?? 1) ?>) →
            </a>
        </div>
    </section>
<?php endif; ?>

<!-- Sagues començades · Per on seguir -->
<?php if (!empty($inProgressSeries)): ?>
    <section class="mb-5 sm:mb-6 bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-4 shadow-sm" aria-label="Sagues començades">
        <div class="flex items-center justify-between gap-2 mb-3">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-6 h-6 rounded-lg bg-forest-50 text-forest-700 border border-forest-200 inline-flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                    </svg>
                </span>
                <h2 class="font-serif text-base sm:text-lg font-semibold text-ink-900 truncate">
                    Sagues començades
                </h2>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-paper-200 text-ink-700 shrink-0">
                    <?= count($inProgressSeries) ?>
                </span>
            </div>
            <span class="hidden sm:inline text-xs text-ink-400">Per on continuar cada saga</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3">
            <?php foreach ($inProgressSeries as $sItem): ?>
                <?php
                $tBook = $sItem['target_book'];
                $tNum = formatSeriesNumber($tBook['series_number'] !== null ? (float) $tBook['series_number'] : null);
                $isReadingNow = ($sItem['mode'] === 'reading');
                $isWishlistNext = (($tBook['status'] ?? '') === 'DESITJAT');
                ?>
                <div class="flex items-center gap-3 p-2.5 sm:p-3 rounded-xl border border-paper-300/80 bg-paper-100/75 hover:border-forest-500 transition-colors">
                    <a href="/llibres/<?= (int) $tBook['id'] ?>"
                       class="w-11 aspect-[2/3] rounded-lg overflow-hidden bg-paper-200 book-cover-frame shrink-0 shadow-sm block">
                        <?php if (!empty($tBook['cover_url'])): ?>
                            <img src="<?= e($tBook['cover_url']) ?>"
                                 alt="<?= e($tBook['title']) ?>"
                                 loading="lazy"
                                 class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full bg-gradient-to-br from-forest-700 to-forest-600 text-paper-50 p-1 flex items-end">
                                <span class="font-serif text-[8px] leading-tight line-clamp-2"><?= e($tBook['title']) ?></span>
                            </div>
                        <?php endif; ?>
                    </a>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <a href="/?saga=<?= e(rawurlencode((string) $sItem['series_name'])) ?>"
                               class="text-xs font-semibold text-forest-700 hover:underline truncate">
                                <?= e($sItem['series_name']) ?>
                            </a>
                            <span class="text-[11px] text-ink-400 shrink-0">
                                <?= (int) $sItem['read_count'] ?>/<?= (int) $sItem['total_count'] ?> llegits
                            </span>
                        </div>

                        <div class="w-full h-1 rounded-full bg-paper-200 overflow-hidden mt-1 mb-1.5">
                            <div class="h-full rounded-full bg-forest-600" style="width: <?= (int) $sItem['progress_percent'] ?>%"></div>
                        </div>

                        <a href="/llibres/<?= (int) $tBook['id'] ?>" class="group block">
                            <span class="inline-flex items-center gap-1 text-[10px] uppercase tracking-wider font-semibold <?= $isReadingNow ? 'text-amberstar-500' : ($isWishlistNext ? 'text-rose-700' : 'text-ink-500') ?>">
                                <?= $isReadingNow ? 'Llegint ara' : ($isWishlistNext ? 'Següent (Desitjat)' : 'Seguir per') ?>
                                <?= $tNum !== '' ? ' · #' . e($tNum) : '' ?>
                            </span>
                            <p class="font-serif text-sm font-semibold text-ink-900 group-hover:text-forest-700 transition-colors truncate leading-snug">
                                <?= e($tBook['title']) ?>
                            </p>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Barra de filtres i cerca en temps real -->
<section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm mb-5 sm:mb-7" aria-label="Filtres de la prestatgeria">
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-paper-200">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar sm:flex-wrap sm:overflow-visible flex-1 min-w-0" role="tablist" aria-label="Filtrar per estat">
            <button type="button"
                    data-status-filter="ALL"
                    class="status-pill active shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors bg-forest-600 text-paper-50 border-forest-600">
                <span>Tots</span>
                <span data-pill-count class="px-1.5 py-0.5 rounded-full text-[11px] bg-paper-50/20 text-paper-50"><?= (int) $stats['total_books'] ?></span>
            </button>

            <?php foreach (BOOK_STATUSES as $statusKey => $meta): ?>
                <button type="button"
                        data-status-filter="<?= e($statusKey) ?>"
                        class="status-pill shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200">
                    <span class="w-1.5 h-1.5 rounded-full <?= e($meta['dot_class']) ?>"></span>
                    <span><?= e($meta['label']) ?></span>
                    <span data-pill-count class="px-1.5 py-0.5 rounded-full text-[11px] bg-paper-200 text-ink-500"><?= (int) ($stats['counts_by_status'][$statusKey] ?? 0) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Interruptor vista graella / llista compacta -->
        <div class="inline-flex items-center p-0.5 rounded-xl bg-paper-200/80 border border-paper-300/80 shrink-0" role="group" aria-label="Format de visualització">
            <button type="button"
                    data-shelf-view="grid"
                    aria-pressed="true"
                    title="Vista en graella de portades"
                    class="p-1.5 rounded-lg text-paper-50 bg-forest-600 shadow-sm transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="7" height="7" x="3" y="3" rx="1"/>
                    <rect width="7" height="7" x="14" y="3" rx="1"/>
                    <rect width="7" height="7" x="14" y="14" rx="1"/>
                    <rect width="7" height="7" x="3" y="14" rx="1"/>
                </svg>
            </button>
            <button type="button"
                    data-shelf-view="list"
                    aria-pressed="false"
                    title="Vista compacta en llista"
                    class="p-1.5 rounded-lg text-ink-500 hover:text-ink-900 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="8" x2="21" y1="6" y2="6"/>
                    <line x1="8" x2="21" y1="12" y2="12"/>
                    <line x1="8" x2="21" y1="18" y2="18"/>
                    <line x1="3" x2="3.01" y1="6" y2="6"/>
                    <line x1="3" x2="3.01" y1="12" y2="12"/>
                    <line x1="3" x2="3.01" y1="18" y2="18"/>
                </svg>
            </button>
        </div>
    </div>

    <?php $hasSeries = !empty($stats['all_series']); ?>
    <div class="grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 pt-3.5">
        <div class="col-span-2 <?= $hasSeries ? 'lg:col-span-4' : 'lg:col-span-5' ?> relative">
            <label for="shelf-search" class="sr-only">Cerca per títol, autor o saga</label>
            <svg class="w-4 h-4 text-ink-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <input type="search"
                   id="shelf-search"
                   placeholder="Cerca per títol, autor o saga..."
                   class="w-full pl-10 pr-4 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600 transition">
        </div>

        <div class="col-span-1 <?= $hasSeries ? 'lg:col-span-2' : 'lg:col-span-3' ?>">
            <label for="shelf-genre" class="sr-only">Filtrar per gènere</label>
            <select id="shelf-genre"
                    class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600 transition">
                <option value="">Tots els gèneres</option>
                <?php foreach ($stats['all_genres'] as $genre): ?>
                    <option value="<?= e(mb_strtolower($genre, 'UTF-8')) ?>"><?= e($genre) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($hasSeries): ?>
            <div class="col-span-1 lg:col-span-2">
                <label for="shelf-series" class="sr-only">Filtrar per saga</label>
                <select id="shelf-series"
                        class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600 transition">
                    <option value="">Totes les sagues</option>
                    <?php foreach ($stats['all_series'] as $sName): ?>
                        <option value="<?= e(mb_strtolower($sName, 'UTF-8')) ?>"><?= e($sName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="col-span-1 lg:col-span-2">
            <label for="shelf-rating" class="sr-only">Filtrar per puntuació</label>
            <select id="shelf-rating"
                    class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600 transition">
                <option value="">Qualsevol nota</option>
                <option value="4.5">4,5+ estrelles</option>
                <option value="4">4+ estrelles</option>
                <option value="3">3+ estrelles</option>
                <option value="UNRATED">Sense nota</option>
            </select>
        </div>

        <div class="<?= $hasSeries ? 'col-span-1' : 'col-span-2' ?> lg:col-span-2">
            <label for="shelf-sort" class="sr-only">Ordenar llibres</label>
            <select id="shelf-sort"
                    class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600 transition">
                <option value="recent">Ordenar: Més recents</option>
                <option value="rating">Ordenar: Millor puntuats</option>
                <option value="series">Ordenar: Saga i volum</option>
                <option value="end_date">Ordenar: Data lectura</option>
                <option value="title">Ordenar: Títol (A–Z)</option>
                <option value="author">Ordenar: Autor (A–Z)</option>
            </select>
        </div>
    </div>

    <div id="shelf-filter-meta" class="hidden mt-3 pt-3 border-t border-paper-200 flex items-center justify-between text-xs text-ink-500">
        <span id="shelf-results-count"></span>
        <button type="button" id="shelf-reset-filters" class="text-forest-700 hover:text-forest-600 font-medium underline underline-offset-2">
            Neteja els filtres
        </button>
    </div>
</section>

<!-- Graella de llibres o estat buit -->
<?php if (empty($books)): ?>
    <section class="bg-paper-50 border border-dashed border-paper-400 rounded-3xl p-10 sm:p-14 text-center max-w-2xl mx-auto">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-forest-50 text-forest-600 flex items-center justify-center mb-4">
            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
            </svg>
        </div>
        <h2 class="font-serif text-2xl font-semibold text-ink-900">La prestatgeria espera el teu primer llibre</h2>
        <p class="text-sm sm:text-base text-ink-500 mt-2 max-w-md mx-auto">
            Comença el teu diari de lectura cercant qualsevol llibre a Open Library o introduint-ne les dades manualment.
        </p>
        <a href="/llibres/nou"
           class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-forest-600 text-paper-50 text-sm font-medium hover:bg-forest-700 shadow-sm transition-colors">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            Afegir el primer llibre
        </a>
    </section>
<?php else: ?>
    <section id="books-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-5">
        <?php foreach ($books as $book): ?>
            <?php require dirname(__DIR__) . '/partials/book-card.php'; ?>
        <?php endforeach; ?>
    </section>

    <section id="shelf-empty-filtered" class="hidden bg-paper-50 border border-paper-300 rounded-2xl p-10 text-center max-w-lg mx-auto mt-6">
        <p class="font-serif text-xl font-medium text-ink-900">Cap llibre coincideix amb aquests filtres</p>
        <p class="text-sm text-ink-500 mt-1.5">Prova amb una altra cerca o neteja els filtres actius.</p>
        <button type="button" id="shelf-empty-reset-btn"
                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-paper-200 text-ink-900 text-sm font-medium hover:bg-paper-300 transition-colors">
            Mostrar tots els llibres
        </button>
    </section>
<?php endif; ?>
