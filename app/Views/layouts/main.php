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

    <!-- Tipografia literària: Newsreader (serif) per a títols i cites + DM Sans per a formularis i dades -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;0,6..72,700;1,6..72,400;1,6..72,500&display=swap" rel="stylesheet">

    <!-- Tailwind CSS via CDN amb paleta personalitzada de paper càlid, verd bosc i terra -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        paper: {
                            50:  '#FFFDF9',
                            100: '#FAF7F2',
                            200: '#F3EDE3',
                            300: '#E8E0D4',
                            400: '#D5C8B6',
                        },
                        ink: {
                            900: '#2B2520',
                            700: '#4A4038',
                            500: '#6B5E53',
                            400: '#8C7D70',
                        },
                        forest: {
                            50:  '#EEF4F0',
                            100: '#D7E6DC',
                            200: '#B5D1BF',
                            500: '#3D6A54',
                            600: '#2F5241',
                            700: '#233F32',
                        },
                        terracotta: {
                            50:  '#FBF1EC',
                            100: '#F5DDD1',
                            200: '#E8BEAA',
                            500: '#B86B47',
                            600: '#9E5636',
                            700: '#7E4328',
                        },
                        amberstar: {
                            400: '#D99B38',
                            500: '#C48625',
                        }
                    },
                    fontFamily: {
                        serif: ['Newsreader', 'Georgia', 'Cambria', 'Times New Roman', 'serif'],
                        sans:  ['DM Sans', 'system-ui', '-apple-system', 'sans-serif'],
                    }
                }
            }
        };
    </script>

    <link rel="stylesheet" href="/assets/css/styles.css">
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
    <script src="/assets/js/app.js"></script>
    <?php foreach ($pageScripts as $scriptPath): ?>
        <script src="<?= e($scriptPath) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
