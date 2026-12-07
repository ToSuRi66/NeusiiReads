<?php
/**
 * Vista d'Estadístiques ampliades i Recap estil Wrapped (`/estadistiques`).
 * Rep `$dashboard` des de `StatsController::index()`.
 */

declare(strict_types=1);

use App\Models\StatsService;

$selectedYear = $dashboard['selected_year'];
$selectedMonth = $dashboard['selected_month'];
$isAllTime = (bool) $dashboard['is_all_time'];
$availableYears = $dashboard['available_years'];
$annualGoal = $dashboard['annual_goal'];
$kpis = $dashboard['kpis'];
$charts = $dashboard['charts'];
$topGenres = $dashboard['top_genres'];
$topAuthors = $dashboard['top_authors'];
$ratingDist = $dashboard['rating_distribution'];
$formats = $dashboard['formats'];
$librarySummary = $dashboard['library_summary'];
$recap = $dashboard['recap'];

$hasPeriodBooks = ((int) $kpis['books_read']) > 0;
$formatBarColors = [
    'PAPER'       => 'bg-forest-600',
    'EBOOK'       => 'bg-amberstar-500',
    'AUDIOLLIBRE' => 'bg-terracotta-500',
];
$formatDotColors = [
    'PAPER'       => 'bg-forest-600',
    'EBOOK'       => 'bg-amberstar-500',
    'AUDIOLLIBRE' => 'bg-terracotta-500',
];
$podiumMedals = [
    0 => ['label' => '1r', 'badge' => 'bg-amberstar-500 text-paper-50'],
    1 => ['label' => '2n', 'badge' => 'bg-paper-300 text-ink-900'],
    2 => ['label' => '3r', 'badge' => 'bg-terracotta-500 text-paper-50'],
];
?>

<div id="stats-page" class="space-y-5 sm:space-y-6">
    <!-- Capçalera i selectors de període -->
    <section class="flex flex-col md:flex-row md:items-end justify-between gap-4 no-print">
        <div>
            <p class="text-xs uppercase tracking-widest text-ink-400 font-semibold">Anàlisi i resum</p>
            <h1 class="font-serif text-3xl sm:text-4xl font-semibold text-ink-900 tracking-tight mt-0.5">
                Estadístiques i Recap
            </h1>
            <p class="text-sm text-ink-500 mt-1">
                Explora el teu ritme de lectura, descobriments i resum imprimible per any o mes.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    id="print-recap-only-btn"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-paper-300 bg-paper-50 text-ink-700 text-xs sm:text-sm font-medium hover:bg-paper-200 shadow-sm transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="18" height="18" x="3" y="3" rx="2"/>
                    <path d="M7 8h10M7 12h6M7 16h8"/>
                </svg>
                <span>Només Recap (1 pàg.)</span>
            </button>
            <button type="button"
                    id="print-recap-btn"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-forest-600 text-paper-50 text-xs sm:text-sm font-medium hover:bg-forest-700 shadow-sm transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect width="12" height="8" x="6" y="14"/>
                </svg>
                <span>Imprimir / Desar PDF</span>
            </button>
        </div>
    </section>

    <!-- Barra de filtres d'any i mes -->
    <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-3 sm:p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 sm:pb-0" role="tablist" aria-label="Filtrar per any">
            <?php foreach ($availableYears as $yr): ?>
                <?php $isActiveYear = (!$isAllTime && (int) $selectedYear === (int) $yr); ?>
                <a href="/estadistiques?any=<?= (int) $yr ?>"
                   class="shrink-0 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors <?= $isActiveYear ? 'bg-ink-900 text-paper-50 border-ink-900 shadow-sm' : 'bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200' ?>">
                    <?= (int) $yr ?>
                </a>
            <?php endforeach; ?>
            <a href="/estadistiques?any=all"
               class="shrink-0 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium border transition-colors <?= $isAllTime ? 'bg-ink-900 text-paper-50 border-ink-900 shadow-sm' : 'bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200' ?>">
                Històric total
            </a>
        </div>

        <?php if (!$isAllTime): ?>
            <div class="flex items-center gap-2 shrink-0">
                <label for="stats-month-select" class="text-xs font-medium text-ink-500">Recap mensual:</label>
                <select id="stats-month-select"
                        data-year="<?= (int) $selectedYear ?>"
                        class="px-3 py-1.5 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                    <option value="">Tot l'any <?= (int) $selectedYear ?></option>
                    <?php foreach (StatsService::MONTHS_FULL as $mNum => $mLabel): ?>
                        <option value="<?= (int) $mNum ?>" <?= $selectedMonth === $mNum ? 'selected' : '' ?>>
                            <?= e($mLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
    </section>

    <!-- Targeta de Repte Anual (quan hi ha un any concret seleccionat) -->
    <?php if (!$isAllTime): ?>
        <?php
        $goalYear = (int) $annualGoal['year'];
        $goalTarget = $annualGoal['target'];
        $goalRead = (int) $annualGoal['read_count'];
        $goalPercent = (int) $annualGoal['percent'];
        $goalReached = (bool) $annualGoal['reached'];
        $goalRemaining = $goalTarget !== null ? max(0, (int) $goalTarget - $goalRead) : 0;
        ?>
        <section id="stats-goal-card"
                 data-goal-year="<?= $goalYear ?>"
                 data-read-count="<?= $goalRead ?>"
                 class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:px-5 sm:py-4 shadow-sm print-avoid-break">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 lg:gap-6">
                <div class="shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs uppercase tracking-wider text-forest-700 font-semibold">
                            Repte de lectura <?= $goalYear ?>
                        </span>
                        <?php if ($goalReached): ?>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-forest-50 text-forest-700 border border-forest-200">
                                Assolit!
                            </span>
                        <?php endif; ?>
                    </div>
                    <p id="stats-goal-value-display" class="font-serif text-2xl font-semibold text-ink-900 mt-0.5">
                        <?php if ($goalTarget !== null): ?>
                            <?= $goalRead ?> <span class="text-base font-normal text-ink-400">/ <?= (int) $goalTarget ?> llibres</span>
                        <?php else: ?>
                            <?= $goalRead ?> <span class="text-base font-normal text-ink-400">llibres llegits el <?= $goalYear ?></span>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="flex-1 min-w-0">
                    <div id="stats-goal-progress-wrap" class="<?= $goalTarget !== null ? '' : 'hidden' ?>">
                        <div class="h-2.5 w-full rounded-full bg-paper-200 overflow-hidden">
                            <div id="stats-goal-progress-bar"
                                 class="h-full rounded-full bg-forest-600 transition-all duration-300"
                                 style="width: <?= $goalPercent ?>%"></div>
                        </div>
                    </div>

                    <p id="stats-goal-status-text" class="<?= $goalTarget !== null ? 'mt-1.5' : '' ?> text-xs <?= $goalTarget !== null ? ($goalReached ? 'font-medium text-forest-700' : 'font-medium text-ink-500') : 'text-ink-400' ?>">
                        <?php if ($goalTarget !== null): ?>
                            <?= $goalReached
                                ? sprintf('Repte del %d aconseguit! (%d%%)', $goalYear, $goalPercent)
                                : sprintf('%d%% completat · Et falten %d %s', $goalPercent, $goalRemaining, $goalRemaining === 1 ? 'llibre' : 'llibres') ?>
                        <?php else: ?>
                            Encara no has definit un objectiu per a aquest any.
                        <?php endif; ?>
                    </p>
                </div>

                <button type="button"
                        id="stats-goal-edit-btn"
                        class="no-print self-start lg:self-center shrink-0 px-3.5 py-2 rounded-xl border border-paper-300 bg-paper-100 text-xs font-semibold text-forest-700 hover:bg-forest-50 hover:border-forest-200 transition-colors">
                    <?= $goalTarget !== null ? 'Canviar repte' : 'Definir repte' ?>
                </button>
            </div>

            <form id="stats-goal-form" class="hidden no-print mt-4 pt-4 border-t border-paper-200 flex flex-wrap items-center gap-2">
                <label for="stats-goal-input" class="text-xs font-medium text-ink-700">
                    Objectiu de llibres per al <?= $goalYear ?>:
                </label>
                <input type="number"
                       id="stats-goal-input"
                       min="1"
                       max="1000"
                       placeholder="Ex: 24"
                       value="<?= $goalTarget !== null ? (int) $goalTarget : '' ?>"
                       class="w-24 px-3 py-1.5 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                <button type="submit"
                        id="stats-goal-save-btn"
                        class="px-3.5 py-1.5 rounded-xl bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                    Guardar
                </button>
                <button type="button"
                        id="stats-goal-cancel-btn"
                        class="px-3 py-1.5 rounded-xl border border-paper-300 text-xs font-medium text-ink-500 hover:bg-paper-200 transition-colors">
                    Cancel·lar
                </button>
                <span class="text-[11px] text-ink-400">Deixa-ho buit per treure el repte.</span>
            </form>
        </section>
    <?php endif; ?>

    <!-- Bloc Recap (estil Wrapped imprimible) -->
    <section id="recap-card" class="recap-print-card bg-paper-50 border border-paper-300 rounded-3xl overflow-hidden shadow-sm">
        <!-- Banda editorial superior -->
        <div class="recap-hero-banner text-paper-50 px-5 sm:px-6 py-4 sm:py-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-[11px] uppercase tracking-[0.22em] opacity-80 font-medium">
                        NeusiiReads · <?= e($recap['subtitle']) ?>
                    </p>
                    <h2 class="font-serif text-3xl sm:text-4xl font-semibold mt-1 tracking-tight">
                        <?= e($recap['title']) ?>
                    </h2>
                </div>

                <?php if ($hasPeriodBooks): ?>
                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                        <div class="px-3.5 py-2 rounded-2xl bg-paper-50/15 backdrop-blur-sm text-center min-w-[76px]">
                            <span class="block font-serif text-xl sm:text-2xl font-semibold leading-none"><?= (int) $kpis['books_read'] ?></span>
                            <span class="block text-[10px] uppercase tracking-wider opacity-85 mt-1"><?= (int) $kpis['books_read'] === 1 ? 'Llibre' : 'Llibres' ?></span>
                        </div>
                        <div class="px-3.5 py-2 rounded-2xl bg-paper-50/15 backdrop-blur-sm text-center min-w-[84px]">
                            <span class="block font-serif text-xl sm:text-2xl font-semibold leading-none"><?= number_format((int) $kpis['total_pages'], 0, ',', '.') ?></span>
                            <span class="block text-[10px] uppercase tracking-wider opacity-85 mt-1">Pàgines</span>
                        </div>
                        <?php if ($kpis['avg_rating'] !== null): ?>
                            <div class="px-3.5 py-2 rounded-2xl bg-paper-50/15 backdrop-blur-sm text-center min-w-[76px]">
                                <span class="block font-serif text-xl sm:text-2xl font-semibold leading-none"><?= e(formatRating((float) $kpis['avg_rating'])) ?> ★</span>
                                <span class="block text-[10px] uppercase tracking-wider opacity-85 mt-1">Mitjana</span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="recap-print-body p-4 sm:p-6">
            <?php if (!$hasPeriodBooks): ?>
                <div class="text-center py-8 sm:py-10">
                    <div class="w-14 h-14 rounded-2xl bg-paper-200 text-ink-400 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                        </svg>
                    </div>
                    <h3 class="font-serif text-xl font-semibold text-ink-900">
                        Encara no hi ha llibres acabats en aquest període
                    </h3>
                    <p class="text-sm text-ink-500 mt-1.5 max-w-md mx-auto">
                        Quan marquis algun llibre com a <strong>Llegit</strong>, aquí apareixeran el podi, el collage de portades, els teus gèneres estrella i les gràfiques.
                    </p>
                    <a href="/"
                       class="no-print inline-flex items-center gap-1.5 mt-4 px-4 py-2 rounded-xl bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                        Anar a la prestatgeria
                    </a>
                </div>
            <?php else: ?>
                <div class="recap-print-main grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
                    <!-- Podi dels millors llibres -->
                    <div class="recap-print-left lg:col-span-7 space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs uppercase tracking-wider text-ink-400 font-semibold">
                                Podi del període
                            </h3>
                            <span class="text-xs text-ink-400">Millor puntuats</span>
                        </div>

                        <div class="recap-print-podium grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <?php foreach ($recap['podium'] as $idx => $pBook): ?>
                                <?php $medal = $podiumMedals[$idx] ?? $podiumMedals[2]; ?>
                                <a href="/llibres/<?= (int) $pBook['id'] ?>"
                                   class="recap-print-podium-card group flex sm:flex-col items-center sm:items-stretch gap-3 p-3 rounded-2xl border border-paper-300/80 bg-paper-100/70 hover:border-forest-500 transition-colors">
                                    <div class="recap-print-podium-cover relative w-14 sm:w-full sm:max-w-[128px] sm:mx-auto shrink-0 aspect-[2/3] rounded-xl overflow-hidden bg-paper-200 book-cover-frame">
                                        <?php if (!empty($pBook['cover_url'])): ?>
                                            <img src="<?= e($pBook['cover_url']) ?>"
                                                 alt="<?= e($pBook['title']) ?>"
                                                 class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300">
                                        <?php else: ?>
                                            <div class="w-full h-full bg-gradient-to-br from-forest-700 to-forest-600 text-paper-50 p-2.5 flex flex-col justify-between">
                                                <span class="text-[8px] uppercase tracking-wider opacity-70">NeusiiReads</span>
                                                <span class="font-serif text-xs font-semibold leading-tight line-clamp-2"><?= e($pBook['title']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <span class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold shadow-sm <?= e($medal['badge']) ?>">
                                            <?= e($medal['label']) ?>
                                        </span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-serif text-sm font-semibold text-ink-900 group-hover:text-forest-700 transition-colors line-clamp-2 leading-snug">
                                            <?= e($pBook['title']) ?>
                                        </p>
                                        <p class="text-xs text-ink-500 truncate mt-0.5"><?= e($pBook['author']) ?></p>
                                        <?php if ($pBook['rating'] !== null): ?>
                                            <p class="text-xs font-semibold text-amberstar-500 mt-1.5">
                                                ★ <?= e(formatRating((float) $pBook['rating'])) ?> / 5
                                            </p>
                                        <?php else: ?>
                                            <p class="text-[11px] text-ink-400 italic mt-1.5">Sense puntuació</p>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <!-- Destacats de gènere, autor i cites -->
                        <div class="recap-print-highlights grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1">
                            <div class="rounded-2xl bg-paper-100 border border-paper-300/80 px-3.5 py-3">
                                <span class="block text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Gènere estrella</span>
                                <span class="block font-serif text-base font-semibold text-ink-900 mt-0.5 truncate">
                                    <?= $recap['top_genre'] !== null ? e($recap['top_genre']['name']) : '—' ?>
                                </span>
                                <?php if ($recap['top_genre'] !== null): ?>
                                    <span class="block text-[11px] text-ink-500 mt-0.5">
                                        <?= (int) $recap['top_genre']['count'] ?> <?= (int) $recap['top_genre']['count'] === 1 ? 'llibre' : 'llibres' ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="rounded-2xl bg-paper-100 border border-paper-300/80 px-3.5 py-3">
                                <span class="block text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Autor/a destacat/da</span>
                                <span class="block font-serif text-base font-semibold text-ink-900 mt-0.5 truncate">
                                    <?= $recap['top_author'] !== null ? e($recap['top_author']['name']) : '—' ?>
                                </span>
                                <?php if ($recap['top_author'] !== null): ?>
                                    <span class="block text-[11px] text-ink-500 mt-0.5">
                                        <?= (int) $recap['top_author']['count'] ?> <?= (int) $recap['top_author']['count'] === 1 ? 'llibre' : 'llibres' ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="rounded-2xl bg-paper-100 border border-paper-300/80 px-3.5 py-3">
                                <span class="block text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Cites guardades</span>
                                <span class="block font-serif text-base font-semibold text-ink-900 mt-0.5">
                                    <?= (int) $recap['total_quotes'] ?>
                                </span>
                                <span class="block text-[11px] text-ink-500 mt-0.5">
                                    Fragments del període
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Collage de portades i Cita destacada -->
                    <div class="recap-print-right lg:col-span-5 flex flex-col justify-between gap-5">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <h3 class="text-xs uppercase tracking-wider text-ink-400 font-semibold">
                                    Collage de lectures
                                </h3>
                                <?php if ((int) $recap['total_in_period'] > count($recap['collage'])): ?>
                                    <span class="text-[11px] text-ink-400">
                                        +<?= (int) $recap['total_in_period'] - count($recap['collage']) ?> més
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="recap-print-collage grid grid-cols-4 sm:grid-cols-6 lg:grid-cols-4 xl:grid-cols-6 gap-2">
                                <?php foreach ($recap['collage'] as $cBook): ?>
                                    <a href="/llibres/<?= (int) $cBook['id'] ?>"
                                       title="<?= e($cBook['title']) ?> — <?= e($cBook['author']) ?>"
                                       class="relative block aspect-[2/3] rounded-lg overflow-hidden bg-paper-200 book-cover-frame shadow-sm hover:-translate-y-0.5 transition-transform">
                                        <?php if (!empty($cBook['cover_url'])): ?>
                                            <img src="<?= e($cBook['cover_url']) ?>"
                                                 alt="<?= e($cBook['title']) ?>"
                                                 loading="lazy"
                                                 class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-full bg-gradient-to-br from-forest-700 to-forest-600 text-paper-50 p-1.5 flex items-end">
                                                <span class="font-serif text-[9px] leading-tight line-clamp-2"><?= e($cBook['title']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php if ($recap['featured_quote'] !== null): ?>
                            <?php $fq = $recap['featured_quote']; ?>
                            <blockquote class="quote-card bg-paper-100 border border-paper-300/90 rounded-2xl pl-9 pr-4 py-4">
                                <p class="font-serif italic text-sm sm:text-[15px] leading-relaxed text-ink-900 line-clamp-4">
                                    <?= e($fq['text']) ?>
                                </p>
                                <footer class="mt-2.5 text-xs text-ink-500">
                                    <a href="/llibres/<?= (int) $fq['book_id'] ?>" class="font-medium text-forest-700 hover:underline">
                                        <?= e($fq['book_title']) ?>
                                    </a>
                                    <span>· <?= e($fq['book_author']) ?></span>
                                    <?php if ($fq['page'] !== null): ?>
                                        <span class="text-ink-400">(pàg. <?= (int) $fq['page'] ?>)</span>
                                    <?php endif; ?>
                                </footer>
                            </blockquote>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Graella de KPIs detallats -->
    <section class="stats-print-kpis grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 print-avoid-break">
        <div class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 shadow-sm">
            <span class="text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Llibres llegits</span>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900 mt-1"><?= (int) $kpis['books_read'] ?></p>
            <p class="text-xs text-ink-400 mt-1">
                <?php if (!$isAllTime && $selectedMonth === null && $kpis['best_month'] !== null): ?>
                    Millor mes: <strong class="text-ink-700"><?= e($kpis['best_month']['label']) ?></strong> (<?= (int) $kpis['best_month']['books'] ?>)
                <?php else: ?>
                    Total històric: <?= (int) $librarySummary['total_read_all'] ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 shadow-sm">
            <span class="text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Pàgines llegides</span>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-ink-900 mt-1">
                <?= number_format((int) $kpis['total_pages'], 0, ',', '.') ?>
            </p>
            <p class="text-xs text-ink-400 mt-1">
                <?php if ((int) ($kpis['paged_books_count'] ?? 0) > 0 && (int) $kpis['total_pages'] > 0): ?>
                    ~<?= number_format((int) round((int) $kpis['total_pages'] / (int) $kpis['paged_books_count']), 0, ',', '.') ?> pàg. de mitjana
                <?php else: ?>
                    Afegeix pàgines a les fitxes
                <?php endif; ?>
            </p>
        </div>

        <div class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 shadow-sm">
            <span class="text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Nota mitjana</span>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-amberstar-500 mt-1">
                <?= $kpis['avg_rating'] !== null ? e(formatRating((float) $kpis['avg_rating'])) . ' ★' : '—' ?>
            </p>
            <p class="text-xs text-ink-400 mt-1">
                <?php if ((int) $kpis['rated_count'] > 0): ?>
                    Sobre <?= (int) $kpis['rated_count'] ?> <?= (int) $kpis['rated_count'] === 1 ? 'llibre puntuat' : 'llibres puntuats' ?>
                <?php else: ?>
                    Encara sense puntuacions
                <?php endif; ?>
            </p>
        </div>

        <div class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 shadow-sm">
            <span class="text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Ritme de lectura</span>
            <p class="font-serif text-2xl sm:text-3xl font-semibold text-forest-700 mt-1">
                <?php if ($kpis['avg_days_per_book'] !== null): ?>
                    <?= e(str_replace('.', ',', (string) $kpis['avg_days_per_book'])) ?> <span class="text-base font-normal text-ink-500">dies</span>
                <?php else: ?>
                    —
                <?php endif; ?>
            </p>
            <p class="text-xs text-ink-400 mt-1">
                <?php if ((int) $kpis['timed_books_count'] > 0): ?>
                    Mitjana per llibre (<?= (int) $kpis['timed_books_count'] ?> amb dates)
                <?php else: ?>
                    Anota dates d'inici i final
                <?php endif; ?>
            </p>
        </div>

        <div class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 shadow-sm">
            <span class="text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Llibre més llarg</span>
            <?php if ($kpis['longest_book'] !== null): ?>
                <a href="/llibres/<?= (int) $kpis['longest_book']['id'] ?>"
                   class="block font-serif text-lg sm:text-xl font-semibold text-ink-900 hover:text-forest-700 transition-colors mt-1 truncate">
                    <?= e($kpis['longest_book']['title']) ?>
                </a>
                <p class="text-xs text-ink-500 mt-1">
                    <?= number_format((int) $kpis['longest_book']['page_count'], 0, ',', '.') ?> pàgines
                </p>
            <?php else: ?>
                <p class="font-serif text-2xl text-ink-400 mt-1">—</p>
                <p class="text-xs text-ink-400 mt-1">Sense dades de pàgines</p>
            <?php endif; ?>
        </div>

        <div class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 shadow-sm">
            <span class="text-[11px] uppercase tracking-wider text-ink-400 font-semibold">Llibre més curt</span>
            <?php if ($kpis['shortest_book'] !== null): ?>
                <a href="/llibres/<?= (int) $kpis['shortest_book']['id'] ?>"
                   class="block font-serif text-lg sm:text-xl font-semibold text-ink-900 hover:text-forest-700 transition-colors mt-1 truncate">
                    <?= e($kpis['shortest_book']['title']) ?>
                </a>
                <p class="text-xs text-ink-500 mt-1">
                    <?= number_format((int) $kpis['shortest_book']['page_count'], 0, ',', '.') ?> pàgines
                </p>
            <?php else: ?>
                <p class="font-serif text-2xl text-ink-400 mt-1">—</p>
                <p class="text-xs text-ink-400 mt-1">Calen almenys 2 llibres amb pàgines</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Gràfic d'evolució mensual (o anual si Històric total) -->
    <section class="stats-print-extended stats-print-chart <?= $hasPeriodBooks ? 'stats-print-page-break' : '' ?> bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-sm print-avoid-break">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <h2 class="font-serif text-xl sm:text-2xl font-semibold text-ink-900">
                    <?= $isAllTime ? 'Evolució per any' : 'Ritme mensual del ' . (int) $selectedYear ?>
                </h2>
                <p class="text-xs text-ink-400 mt-0.5">
                    <?php if ($isAllTime): ?>
                        Clica un any per veure el seu detall mensual<?php if ((int) ($kpis['undated_read_count'] ?? 0) > 0): ?> · <?= (int) $kpis['undated_read_count'] ?> llibres llegits sense data no s'assignen a cap any<?php endif; ?>
                    <?php else: ?>
                        Clica qualsevol mes per obrir el seu Recap mensual
                    <?php endif; ?>
                </p>
            </div>

            <div class="no-print inline-flex items-center p-1 rounded-xl bg-paper-200/80 border border-paper-300/80" role="group" aria-label="Mètrica del gràfic">
                <button type="button"
                        data-chart-metric="books"
                        aria-pressed="true"
                        class="px-3 py-1 rounded-lg text-xs font-semibold bg-forest-600 text-paper-50 shadow-sm transition-colors">
                    Llibres
                </button>
                <button type="button"
                        data-chart-metric="pages"
                        aria-pressed="false"
                        class="px-3 py-1 rounded-lg text-xs font-medium text-ink-500 hover:text-ink-900 transition-colors">
                    Pàgines
                </button>
            </div>
        </div>

        <?php if (!$isAllTime): ?>
            <?php
            $maxBooks = max(1, (int) $charts['max_books']);
            $maxPages = max(1, (int) $charts['max_pages']);
            ?>
            <div class="stats-print-bars grid grid-cols-12 gap-1.5 sm:gap-3 items-end h-40 sm:h-48 pt-4">
                <?php foreach ($charts['monthly'] as $item): ?>
                    <?php
                    $booksPct = $item['books'] > 0 ? (int) round(($item['books'] / $maxBooks) * 100) : 0;
                    $pagesPct = $item['pages'] > 0 ? (int) round(($item['pages'] / $maxPages) * 100) : 0;
                    $isSelectedMonth = ($selectedMonth === (int) $item['month']);
                    $barHref = $isSelectedMonth
                        ? '/estadistiques?any=' . (int) $selectedYear
                        : '/estadistiques?any=' . (int) $selectedYear . '&mes=' . (int) $item['month'];
                    $pagesShort = $item['pages'] >= 1000
                        ? str_replace('.', ',', number_format($item['pages'] / 1000, 1)) . 'k'
                        : (string) $item['pages'];
                    ?>
                    <a href="<?= e($barHref) ?>"
                       title="<?= e($item['label']) ?>: <?= (int) $item['books'] ?> llibres · <?= number_format((int) $item['pages'], 0, ',', '.') ?> pàgines"
                       data-bar-books-pct="<?= $booksPct ?>"
                       data-bar-pages-pct="<?= $pagesPct ?>"
                       data-bar-books-label="<?= (int) $item['books'] ?>"
                       data-bar-pages-label="<?= e($pagesShort) ?>"
                       class="group flex flex-col items-center h-full justify-end gap-1.5">
                        <span data-bar-value class="text-[10px] sm:text-xs font-semibold text-ink-700 <?= $item['books'] > 0 ? '' : 'opacity-0' ?>">
                            <?= (int) $item['books'] ?>
                        </span>
                        <div class="w-full flex-1 flex items-end justify-center bg-paper-100 rounded-t-lg overflow-hidden border border-paper-200/80">
                            <div data-bar-fill
                                 class="w-full rounded-t-md transition-all duration-300 <?= $isSelectedMonth ? 'bg-amberstar-500' : 'bg-forest-600 group-hover:bg-forest-500' ?>"
                                 style="height: <?= $booksPct > 0 ? max(8, $booksPct) : 0 ?>%"></div>
                        </div>
                        <span class="text-[10px] sm:text-xs font-medium <?= $isSelectedMonth ? 'text-amberstar-500 font-bold' : 'text-ink-500 group-hover:text-ink-900' ?>">
                            <?= e($item['short']) ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <?php if (empty($charts['yearly'])): ?>
                <p class="text-sm text-ink-400 italic text-center py-8">Encara no hi ha llibres acabats registrats.</p>
            <?php else: ?>
                <?php
                $maxBooks = max(1, (int) $charts['max_books']);
                $maxPages = max(1, (int) $charts['max_pages']);
                ?>
                <div class="stats-print-bars stats-print-bars-yearly flex items-end justify-start sm:justify-center gap-3 sm:gap-5 h-40 sm:h-48 pt-4 overflow-x-auto pb-1">
                    <?php foreach ($charts['yearly'] as $item): ?>
                        <?php
                        $booksPct = $item['books'] > 0 ? (int) round(($item['books'] / $maxBooks) * 100) : 0;
                        $pagesPct = $item['pages'] > 0 ? (int) round(($item['pages'] / $maxPages) * 100) : 0;
                        $pagesShort = $item['pages'] >= 1000
                            ? str_replace('.', ',', number_format($item['pages'] / 1000, 1)) . 'k'
                            : (string) $item['pages'];
                        ?>
                        <a href="/estadistiques?any=<?= (int) $item['year'] ?>"
                           title="<?= (int) $item['year'] ?>: <?= (int) $item['books'] ?> llibres · <?= number_format((int) $item['pages'], 0, ',', '.') ?> pàgines"
                           data-bar-books-pct="<?= $booksPct ?>"
                           data-bar-pages-pct="<?= $pagesPct ?>"
                           data-bar-books-label="<?= (int) $item['books'] ?>"
                           data-bar-pages-label="<?= e($pagesShort) ?>"
                           class="group flex flex-col items-center h-full justify-end gap-1.5 w-14 sm:w-16 shrink-0">
                            <span data-bar-value class="text-xs font-semibold text-ink-700 <?= $item['books'] > 0 ? '' : 'opacity-0' ?>">
                                <?= (int) $item['books'] ?>
                            </span>
                            <div class="w-full flex-1 flex items-end justify-center bg-paper-100 rounded-t-xl overflow-hidden border border-paper-200/80">
                                <div data-bar-fill
                                     class="w-full rounded-t-lg bg-forest-600 group-hover:bg-forest-500 transition-all duration-300"
                                     style="height: <?= $booksPct > 0 ? max(8, $booksPct) : 0 ?>%"></div>
                            </div>
                            <span class="text-xs font-semibold text-ink-700 group-hover:text-forest-700">
                                <?= (int) $item['year'] ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <!-- Graella de desglossaments: Gèneres, Puntuacions, Formats i Autors -->
    <div class="stats-print-extended stats-print-breakdowns grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Gèneres més llegits -->
        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-5 shadow-sm print-avoid-break">
            <h2 class="font-serif text-xl font-semibold text-ink-900 mb-4">Gèneres més llegits</h2>
            <?php if (empty($topGenres)): ?>
                <p class="text-sm text-ink-400 italic py-4">Sense gèneres registrats en aquest període.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($topGenres as $g): ?>
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs mb-1">
                                <span class="font-medium text-ink-900 truncate"><?= e($g['name']) ?></span>
                                <span class="text-ink-500 shrink-0">
                                    <?= (int) $g['count'] ?> (<?= (int) $g['percentage'] ?>%)
                                </span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-paper-200 overflow-hidden">
                                <div class="h-full rounded-full bg-forest-600" style="width: <?= (int) $g['bar_width'] ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Distribució de puntuacions -->
        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-5 shadow-sm print-avoid-break">
            <h2 class="font-serif text-xl font-semibold text-ink-900 mb-4">Distribució de puntuacions</h2>
            <?php if ((int) $kpis['rated_count'] === 0): ?>
                <p class="text-sm text-ink-400 italic py-4">Encara no has puntuat cap llibre d'aquest període.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($ratingDist as $bucket): ?>
                        <div class="flex items-center gap-3 text-xs">
                            <span class="w-12 font-semibold text-ink-700 shrink-0"><?= e($bucket['label']) ?></span>
                            <div class="flex-1 h-2.5 rounded-full bg-paper-200 overflow-hidden">
                                <div class="h-full rounded-full bg-amberstar-500" style="width: <?= (int) $bucket['bar_width'] ?>%"></div>
                            </div>
                            <span class="w-14 text-right text-ink-500 shrink-0">
                                <?= (int) $bucket['count'] ?> (<?= (int) $bucket['percentage'] ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Formats de lectura -->
        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-5 shadow-sm print-avoid-break">
            <h2 class="font-serif text-xl font-semibold text-ink-900 mb-4">Formats de lectura</h2>
            <?php if (!$hasPeriodBooks): ?>
                <p class="text-sm text-ink-400 italic py-4">Sense lectures acabades en aquest període.</p>
            <?php else: ?>
                <!-- Barra segmentada -->
                <div class="h-3.5 w-full rounded-full bg-paper-200 overflow-hidden flex mb-5">
                    <?php foreach ($formats as $fmt): ?>
                        <?php if ((int) $fmt['count'] > 0): ?>
                            <div class="h-full <?= e($formatBarColors[$fmt['code']] ?? 'bg-forest-600') ?>"
                                 style="width: <?= (int) $fmt['percentage'] ?>%"
                                 title="<?= e($fmt['label']) ?>: <?= (int) $fmt['count'] ?> (<?= (int) $fmt['percentage'] ?>%)"></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <?php foreach ($formats as $fmt): ?>
                        <div class="rounded-xl bg-paper-100 border border-paper-300/80 p-2.5">
                            <div class="flex items-center gap-1.5 text-xs text-ink-500">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0 <?= e($formatDotColors[$fmt['code']] ?? 'bg-forest-600') ?>"></span>
                                <span class="truncate font-medium"><?= e($fmt['label']) ?></span>
                            </div>
                            <p class="font-serif text-xl font-semibold text-ink-900 mt-1.5">
                                <?= (int) $fmt['count'] ?>
                            </p>
                            <p class="text-[11px] text-ink-400"><?= (int) $fmt['percentage'] ?>%</p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Autors més llegits -->
        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-5 shadow-sm print-avoid-break">
            <h2 class="font-serif text-xl font-semibold text-ink-900 mb-4">Autors més llegits</h2>
            <?php if (empty($topAuthors)): ?>
                <p class="text-sm text-ink-400 italic py-4">Sense autors registrats en aquest període.</p>
            <?php else: ?>
                <ol class="space-y-2.5">
                    <?php foreach ($topAuthors as $index => $author): ?>
                        <li class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl bg-paper-100 border border-paper-300/70">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-6 h-6 rounded-full bg-paper-200 text-ink-700 text-xs font-semibold inline-flex items-center justify-center shrink-0">
                                    <?= $index + 1 ?>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-ink-900 truncate"><?= e($author['name']) ?></p>
                                    <?php if ((int) $author['pages'] > 0): ?>
                                        <p class="text-[11px] text-ink-400">
                                            <?= number_format((int) $author['pages'], 0, ',', '.') ?> pàg.
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="block text-xs font-semibold text-ink-900">
                                    <?= (int) $author['count'] ?> <?= (int) $author['count'] === 1 ? 'llibre' : 'llibres' ?>
                                </span>
                                <?php if ($author['avg_rating'] !== null): ?>
                                    <span class="block text-[11px] font-medium text-amberstar-500">
                                        ★ <?= e(formatRating((float) $author['avg_rating'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <!-- Fotografia ràpida de tota la biblioteca -->
    <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-5 shadow-sm no-print">
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-ink-500">
            <span class="font-semibold uppercase tracking-wider text-ink-400">Estat actual de la biblioteca</span>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                <span><strong class="text-ink-900"><?= (int) $librarySummary['total_books'] ?></strong> totals</span>
                <span><strong class="text-forest-700"><?= (int) $librarySummary['currently_reading'] ?></strong> llegint</span>
                <span><strong class="text-ink-900"><?= (int) $librarySummary['to_read'] ?></strong> per llegir</span>
                <span><strong class="text-rose-700"><?= (int) $librarySummary['wishlist'] ?></strong> desitjats</span>
                <span><strong class="text-terracotta-700"><?= (int) $librarySummary['abandoned'] ?></strong> abandonats</span>
                <span><a href="/casa" class="hover:underline"><strong class="text-forest-700"><?= (int) ($librarySummary['owned_count'] ?? 0) ?></strong> a casa</a></span>
            </div>
        </div>
    </section>
</div>
