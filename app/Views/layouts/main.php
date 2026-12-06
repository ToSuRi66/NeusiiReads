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
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#27d3f5">
    <title><?= e($fullTitle) ?></title>

    <!-- Aplica el tema guardat abans del pintat per evitar flash blanc en mode nocturn -->
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('neusiireads_theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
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
    <main class="flex-1 w-full max-w-6xl mx-auto px-3.5 sm:px-6 lg:px-8 pt-5 pb-24 sm:py-9">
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
