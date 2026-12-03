<?php
/**
 * Vista 404 literària quan una ruta o llibre no existeix.
 */

declare(strict_types=1);
?>
<section class="bg-paper-50 border border-paper-300 rounded-3xl p-10 sm:p-14 text-center max-w-lg mx-auto my-8 shadow-sm">
    <p class="text-xs uppercase tracking-[0.2em] text-terracotta-600 font-semibold mb-2">Error 404</p>
    <h1 class="font-serif text-3xl font-semibold text-ink-900">Pàgina no trobada</h1>
    <p class="text-sm text-ink-500 mt-2 leading-relaxed">
        Sembla que aquesta pàgina del diari encara no s'ha escrit o el llibre s'ha eliminat.
    </p>
    <a href="/"
       class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-forest-600 text-paper-50 text-sm font-medium hover:bg-forest-700 transition-colors">
        Tornar a la prestatgeria
    </a>
</section>
