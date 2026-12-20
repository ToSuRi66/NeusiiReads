<?php
/**
 * Layout HTML5 mestre de NeusiiReads (`app/Views/layouts/main.php`).
 *
 * Variables injectades pel Controlador base (`Controller::render`):
 * - $pageTitle (string)
 * - $activeNav (string): 'shelf' | 'new' | 'detail' | ''
 * - $content (string): HTML renderitzat de la vista específica
 * - $pageScripts (array<int, string>): scripts JS específics de la vista
 */

declare(strict_types=1);

$fullTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' · NeusiiReads'
    : 'NeusiiReads · Diari de lectura';
$activeNav = $activeNav ?? '';
$pageScripts = $pageScripts ?? [];
$mainMaxWidth = !empty($wideLayout) ? 'max-w-[1480px]' : 'max-w-6xl';
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" id="meta-theme-color" content="#27d3f5">
    <title><?= e($fullTitle) ?></title>

    <!-- Aplica el tema i la paleta guardats abans del pintat per evitar flash visual -->
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('neusiireads_theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
                const allowedPalettes = ['cyan', 'paper', 'lavender', 'coral', 'emerald'];
                const savedPalette = localStorage.getItem('neusiireads_palette') || 'cyan';
                const palette = allowedPalettes.includes(savedPalette) ? savedPalette : 'cyan';
                document.documentElement.dataset.palette = palette;
                const themeColors = { cyan: '#27d3f5', paper: '#2f5241', lavender: '#8b5cf6', coral: '#f43f5e', emerald: '#10b981' };
                const meta = document.getElementById('meta-theme-color');
                if (meta && themeColors[palette]) meta.setAttribute('content', themeColors[palette]);
            } catch (_) {}
        })();
    </script>

    <!-- Tipografia literària autoallotjada 100% offline: Newsreader (serif) + DM Sans (sans) -->
    <link rel="stylesheet" href="<?= e(assetUrl('/assets/css/fonts.css')) ?>">

    <!-- Tailwind CSS compilat en local (funciona 100% offline i sense flash d'estils) -->
    <link rel="stylesheet" href="<?= e(assetUrl('/assets/css/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('/assets/css/styles.css')) ?>">
</head>
<body class="bg-paper-100 text-ink-900 font-sans antialiased min-h-screen flex flex-col selection:bg-forest-100 selection:text-forest-700">

    <!-- Barra de navegació superior -->
    <header class="sticky top-0 z-30 bg-paper-50/95 backdrop-blur-sm border-b border-paper-300/80">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-14 sm:h-16 flex items-center justify-between gap-3">
            <a href="/" class="flex items-center gap-2.5 sm:gap-3 group min-w-0">
                <span class="brand-badge w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center transition-all shrink-0">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                </span>
                <div class="leading-tight truncate">
                    <span class="font-serif text-lg sm:text-2xl font-semibold tracking-tight text-ink-900 block truncate">NeusiiReads</span>
                    <span class="text-[11px] uppercase tracking-widest text-ink-400 hidden sm:block">Diari personal de lectura</span>
                </div>
            </a>

            <nav class="flex items-center gap-1.5 sm:gap-3 shrink-0" aria-label="Navegació principal">
                <a href="/"
                   class="hidden sm:inline-flex px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $activeNav === 'shelf' ? 'bg-paper-200 text-ink-900' : 'text-ink-500 hover:text-ink-900 hover:bg-paper-200/60' ?>">
                    Prestatgeria
                </a>
                <a href="/casa"
                   class="hidden sm:inline-flex px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $activeNav === 'home-library' ? 'bg-paper-200 text-ink-900' : 'text-ink-500 hover:text-ink-900 hover:bg-paper-200/60' ?>">
                    A casa
                </a>
                <a href="/cites"
                   class="hidden sm:inline-flex px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $activeNav === 'quotes' ? 'bg-paper-200 text-ink-900' : 'text-ink-500 hover:text-ink-900 hover:bg-paper-200/60' ?>">
                    Cites
                </a>
                <a href="/estadistiques"
                   class="hidden sm:inline-flex px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $activeNav === 'stats' ? 'bg-paper-200 text-ink-900' : 'text-ink-500 hover:text-ink-900 hover:bg-paper-200/60' ?>">
                    Estadístiques
                </a>
                <a href="/copies"
                   class="hidden sm:inline-flex px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $activeNav === 'backups' ? 'bg-paper-200 text-ink-900' : 'text-ink-500 hover:text-ink-900 hover:bg-paper-200/60' ?>">
                    Còpies
                </a>
                <a href="/llibres/nou"
                   class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium bg-forest-600 text-paper-50 hover:bg-forest-700 shadow-sm transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    <span>Afegir llibre</span>
                </a>
                <a href="/casa"
                   aria-label="Biblioteca de casa"
                   title="Biblioteca de casa"
                   class="sm:hidden inline-flex items-center gap-1 px-2.5 h-9 rounded-lg border text-xs font-medium transition-colors shrink-0 <?= $activeNav === 'home-library' ? 'border-forest-500 bg-forest-50 text-forest-700' : 'border-paper-300 bg-paper-100 text-ink-700 hover:bg-paper-200' ?>">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span>A casa</span>
                </a>
                <button type="button"
                        id="global-search-open-btn"
                        aria-label="Cerca global (Ctrl+K)"
                        title="Cerca global (Ctrl+K)"
                        class="h-9 px-2.5 rounded-lg border border-paper-300 bg-paper-100 text-ink-700 hover:bg-paper-200 inline-flex items-center justify-center gap-1.5 shrink-0 transition-colors">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <kbd class="hidden lg:inline-block text-[10px] font-mono px-1.5 py-0.5 rounded bg-paper-200 text-ink-500">Ctrl K</kbd>
                </button>
                <button type="button"
                        id="appearance-open-btn"
                        aria-label="Configuració d'aparença i colors"
                        title="Configuració d'aparença i colors"
                        class="w-9 h-9 rounded-lg border border-paper-300 bg-paper-100 text-ink-700 hover:bg-paper-200 inline-flex items-center justify-center shrink-0 transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/>
                        <circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/>
                        <circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/>
                        <circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/>
                        <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>
                    </svg>
                </button>
                <button type="button"
                        id="theme-toggle-btn"
                        aria-label="Canviar a mode nocturn"
                        title="Canviar a mode nocturn"
                        class="w-9 h-9 rounded-lg border border-paper-300 bg-paper-100 text-ink-700 hover:bg-paper-200 inline-flex items-center justify-center shrink-0 transition-colors">
                    <svg id="theme-icon-moon" class="w-4 h-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                    </svg>
                    <svg id="theme-icon-sun" class="w-4 h-4 hidden dark:block text-amberstar-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                    </svg>
                </button>
            </nav>
        </div>
    </header>

    <!-- Contingut dinàmic de cada vista -->
    <main class="flex-1 w-full <?= e($mainMaxWidth) ?> mx-auto px-3.5 sm:px-6 lg:px-8 pt-5 pb-24 sm:py-8">
        <?= $content ?>
    </main>

    <!-- Peu de pàgina discret i literari -->
    <footer class="hidden sm:block border-t border-paper-300/70 bg-paper-50/70 mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-ink-400">
            <p class="font-serif italic text-sm text-ink-500">NeusiiReads — Cada lectura deixa una empremta.</p>
            <p>Dades guardades en local (SQLite)</p>
        </div>
    </footer>

    <!-- Barra de navegació inferior exclusiva per a mòbil (estil app nativa) -->
    <nav class="sm:hidden mobile-bottom-nav fixed bottom-0 inset-x-0 z-40 bg-paper-50/95 backdrop-blur-md border-t border-paper-300/90 shadow-lg"
         aria-label="Navegació mòbil">
        <div class="grid grid-cols-5 items-center h-16 px-1">
            <a href="/"
               class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl transition-colors <?= $activeNav === 'shelf' ? 'text-forest-700 font-semibold' : 'text-ink-500' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                </svg>
                <span class="text-[10px]">Llibres</span>
            </a>

            <a href="/cites"
               class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl transition-colors <?= $activeNav === 'quotes' ? 'text-forest-700 font-semibold' : 'text-ink-500' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/>
                    <path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/>
                </svg>
                <span class="text-[10px]">Cites</span>
            </a>

            <a href="/llibres/nou"
               class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl transition-colors">
                <span class="w-10 h-7 rounded-full inline-flex items-center justify-center bg-forest-600 text-paper-50 shadow-sm">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                <span class="text-[10px] font-medium <?= $activeNav === 'new' ? 'text-forest-700 font-semibold' : 'text-ink-700' ?>">Afegir</span>
            </a>

            <a href="/estadistiques"
               class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl transition-colors <?= $activeNav === 'stats' ? 'text-forest-700 font-semibold' : 'text-ink-500' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 3v18h18"/>
                    <path d="M18 17V9"/>
                    <path d="M13 17V5"/>
                    <path d="M8 17v-3"/>
                </svg>
                <span class="text-[10px]">Recap</span>
            </a>

            <a href="/copies"
               class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl transition-colors <?= $activeNav === 'backups' ? 'text-forest-700 font-semibold' : 'text-ink-500' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
                <span class="text-[10px]">Còpies</span>
            </a>
        </div>
    </nav>

    <!-- Modal de Cerca Global (Ctrl+K) -->
    <div id="global-search-modal"
         class="hidden no-print fixed inset-0 z-50 flex items-start justify-center pt-12 sm:pt-20 px-3 sm:px-4 bg-ink-900/45 backdrop-blur-[2px]"
         role="dialog"
         aria-modal="true"
         aria-labelledby="global-search-title">
        <div class="bg-paper-50 border border-paper-300 rounded-2xl w-full max-w-xl shadow-2xl overflow-hidden">
            <h2 id="global-search-title" class="sr-only">Cerca global</h2>
            <div class="flex items-center gap-2.5 px-4 py-3 border-b border-paper-200">
                <svg class="w-5 h-5 text-forest-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
                <input type="search"
                       id="global-search-input"
                       autocomplete="off"
                       placeholder="Cerca llibres, autors, sagues, cites o prestatges..."
                       class="flex-1 bg-transparent text-base sm:text-sm text-ink-900 placeholder:text-ink-400 focus:outline-none">
                <button type="button"
                        id="global-search-close-btn"
                        class="px-2 py-1 rounded-lg text-xs font-medium text-ink-400 hover:text-ink-900 hover:bg-paper-200">
                    Esc
                </button>
            </div>

            <div id="global-search-results" class="max-h-[65vh] overflow-y-auto p-3 space-y-3 text-sm">
                <p class="text-xs text-ink-400 px-2 py-4 text-center">
                    Escriu almenys 2 caràcters per cercar a tota la biblioteca (llibres, sagues, cites i ubicacions de casa).
                </p>
            </div>
        </div>
    </div>

    <!-- Modal de Configuració d'Aparença (paletes de color, mode clar/fosc i vista per defecte) -->
    <div id="appearance-modal"
         class="hidden no-print fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/45 backdrop-blur-[2px]"
         role="dialog"
         aria-modal="true"
         aria-labelledby="appearance-modal-title">
        <div class="bg-paper-50 border border-paper-300 rounded-2xl w-full max-w-md p-5 sm:p-6 shadow-2xl space-y-5">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-paper-200">
                <div>
                    <h2 id="appearance-modal-title" class="font-serif text-xl font-semibold text-ink-900">Aparença i tema</h2>
                    <p class="text-xs text-ink-400">Personalitza els colors del teu diari (es guarda en aquest dispositiu)</p>
                </div>
                <button type="button"
                        id="appearance-close-btn"
                        aria-label="Tancar configuració"
                        class="w-8 h-8 rounded-lg text-ink-400 hover:text-ink-900 hover:bg-paper-200 inline-flex items-center justify-center">
                    ×
                </button>
            </div>

            <!-- Mode Clar / Nocturn -->
            <div>
                <span class="block text-xs uppercase tracking-wider text-ink-400 font-semibold mb-2">Mode de pantalla</span>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button"
                            data-appearance-mode="light"
                            class="px-3 py-2 rounded-xl border text-xs font-semibold transition-colors">
                        Clar (dia)
                    </button>
                    <button type="button"
                            data-appearance-mode="dark"
                            class="px-3 py-2 rounded-xl border text-xs font-semibold transition-colors">
                        Nocturn (fosc)
                    </button>
                </div>
            </div>

            <!-- Selector de paletes -->
            <div>
                <span class="block text-xs uppercase tracking-wider text-ink-400 font-semibold mb-2">Paleta de color</span>
                <div class="grid grid-cols-1 gap-2">
                    <button type="button" data-palette-option="cyan"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border text-left transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full shrink-0 shadow-sm" style="background: linear-gradient(135deg, #27d3f5, #0ba3c4);"></span>
                            <div class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-900">Turquesa vibrant</span>
                                <span class="block text-[11px] text-ink-400">Color principal #27D3F5 amb accents vius</span>
                            </div>
                        </div>
                        <span data-palette-check class="text-xs font-bold text-forest-700 hidden">✓</span>
                    </button>

                    <button type="button" data-palette-option="paper"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border text-left transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full shrink-0 shadow-sm" style="background: linear-gradient(135deg, #2f5241, #b86b47);"></span>
                            <div class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-900">Paper i Bosc (clàssic)</span>
                                <span class="block text-[11px] text-ink-400">Estil quadern càlid original</span>
                            </div>
                        </div>
                        <span data-palette-check class="text-xs font-bold text-forest-700 hidden">✓</span>
                    </button>

                    <button type="button" data-palette-option="lavender"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border text-left transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full shrink-0 shadow-sm" style="background: linear-gradient(135deg, #a78bfa, #7c3aed);"></span>
                            <div class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-900">Lavanda</span>
                                <span class="block text-[11px] text-ink-400">Violeta lluminós i suau</span>
                            </div>
                        </div>
                        <span data-palette-check class="text-xs font-bold text-forest-700 hidden">✓</span>
                    </button>

                    <button type="button" data-palette-option="coral"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border text-left transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full shrink-0 shadow-sm" style="background: linear-gradient(135deg, #fb7185, #e11d48);"></span>
                            <div class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-900">Corall</span>
                                <span class="block text-[11px] text-ink-400">Rosa càlid i energia</span>
                            </div>
                        </div>
                        <span data-palette-check class="text-xs font-bold text-forest-700 hidden">✓</span>
                    </button>

                    <button type="button" data-palette-option="emerald"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border text-left transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full shrink-0 shadow-sm" style="background: linear-gradient(135deg, #34d399, #059669);"></span>
                            <div class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-900">Maragda</span>
                                <span class="block text-[11px] text-ink-400">Verd menta fresc i net</span>
                            </div>
                        </div>
                        <span data-palette-check class="text-xs font-bold text-forest-700 hidden">✓</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de la Ruleta "Què llegeixo ara?" -->
    <div id="roulette-modal"
         class="hidden no-print fixed inset-0 z-50 flex items-center justify-center p-3.5 sm:p-4 bg-ink-900/45 backdrop-blur-[2px]"
         role="dialog"
         aria-modal="true"
         aria-labelledby="roulette-modal-title">
        <div class="bg-paper-50 border border-paper-300 rounded-3xl w-full max-w-lg p-5 sm:p-6 shadow-2xl space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-2 pb-3 border-b border-paper-200">
                <div>
                    <p class="text-[11px] uppercase tracking-widest text-forest-600 font-semibold">Selector aleatori</p>
                    <h2 id="roulette-modal-title" class="font-serif text-2xl font-semibold text-ink-900">Què llegeixo ara?</h2>
                </div>
                <button type="button"
                        id="roulette-close-btn"
                        aria-label="Tancar ruleta"
                        class="w-8 h-8 rounded-lg text-ink-400 hover:text-ink-900 hover:bg-paper-200 inline-flex items-center justify-center">
                    ×
                </button>
            </div>

            <!-- Filtres de la ruleta -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div>
                    <label for="roulette-pool" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-400 mb-1">D'on triem?</label>
                    <select id="roulette-pool"
                            class="w-full px-3 py-2 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                        <option value="to_read">Per llegir</option>
                        <option value="owned_unread">Pendents a casa</option>
                        <option value="continue_series">Continuar sagues començades</option>
                        <option value="with_wishlist">Per llegir + Desitjats</option>
                    </select>
                </div>

                <div>
                    <label for="roulette-genre" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-400 mb-1">Gènere</label>
                    <select id="roulette-genre"
                            class="w-full px-3 py-2 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                        <option value="">Qualsevol</option>
                    </select>
                </div>

                <div>
                    <label for="roulette-length" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-400 mb-1">Extensió</label>
                    <select id="roulette-length"
                            class="w-full px-3 py-2 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                        <option value="">Qualsevol</option>
                        <option value="short">Curt (&lt; 250 pàg.)</option>
                        <option value="medium">Mitjà (250–450 pàg.)</option>
                        <option value="long">Llarg (&gt; 450 pàg.)</option>
                    </select>
                </div>
            </div>

            <p id="roulette-pool-count" class="text-xs text-ink-500 text-center">Carregant candidats...</p>

            <!-- Escenari del resultat / animació -->
            <div id="roulette-stage"
                 class="rounded-2xl border border-paper-300 bg-paper-100/80 p-4 sm:p-5 min-h-[168px] flex items-center justify-center">
                <div id="roulette-idle" class="text-center space-y-2 py-2">
                    <div class="w-12 h-12 rounded-2xl bg-forest-50 text-forest-600 border border-forest-200 flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="12" height="12" x="2" y="10" rx="2" ry="2"/>
                            <path d="m17.92 14 3.5-3.5a2.24 2.24 0 0 0 0-3l-5-4.92a2.24 2.24 0 0 0-3 0L10 6"/>
                            <path d="M6 18h.01"/><path d="M10 14h.01"/><path d="M15 6h.01"/><path d="M18 9h.01"/>
                        </svg>
                    </div>
                    <p class="font-serif text-base text-ink-700">Clica «Girar la ruleta» i deixa que l'atzar triï la teva pròxima lectura!</p>
                </div>

                <div id="roulette-result-card" class="hidden w-full flex items-center gap-4"></div>
            </div>

            <!-- Botons d'acció -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 pt-1">
                <button type="button"
                        id="roulette-spin-btn"
                        class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-forest-600 text-paper-50 text-sm font-semibold hover:bg-forest-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-sm transition-all">
                    <span>Girar la ruleta!</span>
                </button>

                <div id="roulette-winner-actions" class="hidden flex items-center gap-2">
                    <button type="button"
                            id="roulette-start-reading-btn"
                            class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-amberstar-500 text-paper-50 text-xs sm:text-sm font-semibold hover:opacity-95 shadow-sm transition-opacity">
                        Començar ara
                    </button>
                    <a id="roulette-open-link"
                       href="#"
                       class="px-3.5 py-2.5 rounded-xl border border-paper-300 bg-paper-100 text-ink-700 text-xs sm:text-sm font-medium hover:bg-paper-200 transition-colors text-center">
                        Fitxa →
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenidor de notificacions flotants (toasts) -->
    <div id="toast-container"
         class="fixed bottom-20 sm:bottom-5 left-4 right-4 sm:left-auto sm:right-5 z-50 flex flex-col gap-2 sm:max-w-sm pointer-events-none"
         aria-live="polite"
         aria-atomic="true"></div>

    <!-- Utilitats JS globals i scripts específics de la vista -->
    <script src="<?= e(assetUrl('/assets/js/app.js')) ?>"></script>
    <?php foreach ($pageScripts as $scriptPath): ?>
        <script src="<?= e(assetUrl($scriptPath)) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
