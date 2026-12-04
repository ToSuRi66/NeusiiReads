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

    <!-- Tipografia literària: Newsreader (serif) per a títols i cites + DM Sans per a formularis i dades -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;0,6..72,700;1,6..72,400;1,6..72,500&display=swap" rel="stylesheet">

    <!-- Tailwind CSS compilat en local (funciona 100% offline i sense flash d'estils) -->
    <link rel="stylesheet" href="<?= e(assetUrl('/assets/css/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('/assets/css/styles.css')) ?>">
</head>
<body class="bg-paper-100 text-ink-900 font-sans antialiased min-h-screen flex flex-col selection:bg-forest-100 selection:text-forest-700">

    <!-- Barra de navegació superior -->
    <header class="sticky top-0 z-30 bg-paper-50/95 backdrop-blur-sm border-b border-paper-300/80">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="/" class="flex items-center gap-3 group">
                <span class="w-9 h-9 rounded-xl bg-forest-600 text-paper-50 flex items-center justify-center shadow-sm group-hover:bg-forest-700 transition-colors">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                </span>
                <div class="leading-tight">
                    <span class="font-serif text-xl sm:text-2xl font-semibold tracking-tight text-ink-900 block">NeusiiReads</span>
                    <span class="text-[11px] uppercase tracking-widest text-ink-400 hidden sm:block">Diari personal de lectura</span>
                </div>
            </a>

            <nav class="flex items-center gap-1.5 sm:gap-3" aria-label="Navegació principal">
                <a href="/"
                   class="px-2.5 sm:px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $activeNav === 'shelf' ? 'bg-paper-200 text-ink-900' : 'text-ink-500 hover:text-ink-900 hover:bg-paper-200/60' ?>">
                    Prestatgeria
                </a>
                <a href="/copies"
                   class="px-2.5 sm:px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $activeNav === 'backups' ? 'bg-paper-200 text-ink-900' : 'text-ink-500 hover:text-ink-900 hover:bg-paper-200/60' ?>">
                    Còpies
                </a>
                <a href="/llibres/nou"
                   class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-lg text-sm font-medium bg-forest-600 text-paper-50 hover:bg-forest-700 shadow-sm transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    <span>Afegir llibre</span>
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
    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-7 sm:py-9">
        <?= $content ?>
    </main>

    <!-- Peu de pàgina discret i literari -->
    <footer class="border-t border-paper-300/70 bg-paper-50/70 mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-ink-400">
            <p class="font-serif italic text-sm text-ink-500">NeusiiReads — Cada lectura deixa una empremta.</p>
            <p>Dades guardades en local (SQLite)</p>
        </div>
    </footer>

    <!-- Contenidor de notificacions flotants (toasts) -->
    <div id="toast-container"
         class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none"
         aria-live="polite"
         aria-atomic="true"></div>

    <!-- Utilitats JS globals i scripts específics de la vista -->
    <script src="<?= e(assetUrl('/assets/js/app.js')) ?>"></script>
    <?php foreach ($pageScripts as $scriptPath): ?>
        <script src="<?= e(assetUrl($scriptPath)) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
