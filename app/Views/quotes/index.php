<?php
/**
 * Vista dedicada de Cites preferides (`/cites`).
 * Rep `$quotes` i `$quotedBooks` des de `QuoteController::index()`.
 */

declare(strict_types=1);
?>

<div id="quotes-page" class="space-y-6">
    <!-- Capçalera -->
    <section class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <p class="text-[11px] sm:text-xs uppercase tracking-[0.2em] text-forest-600 font-semibold mb-1">
                Fragments del diari
            </p>
            <h1 class="font-serif text-2xl sm:text-4xl font-semibold text-ink-900 tracking-tight">
                Cites preferides
            </h1>
            <p class="text-xs sm:text-sm text-ink-500 mt-1">
                Repassa, cerca i edita totes les frases que has guardat dels teus llibres.
            </p>
        </div>

        <span id="quotes-total-pill"
              class="self-start sm:self-end inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-paper-50 border border-paper-300 text-xs sm:text-sm font-medium text-ink-700 shadow-sm shrink-0">
            <span id="quotes-total-num" class="font-serif text-base font-semibold text-forest-700"><?= count($quotes) ?></span>
            <span id="quotes-total-word"><?= count($quotes) === 1 ? 'cita guardada' : 'cites guardades' ?></span>
        </span>
    </section>

    <?php if (empty($quotes)): ?>
        <section class="bg-paper-50 border border-dashed border-paper-400 rounded-3xl p-10 sm:p-14 text-center max-w-2xl mx-auto">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-forest-50 text-forest-600 flex items-center justify-center mb-4">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/>
                    <path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/>
                </svg>
            </div>
            <h2 class="font-serif text-2xl font-semibold text-ink-900">Encara no has guardat cap cita</h2>
            <p class="text-sm text-ink-500 mt-2 max-w-md mx-auto">
                Obre qualsevol llibre de la prestatgeria i afegeix-hi frases o fragments especials per reunir-los tots aquí.
            </p>
            <a href="/"
               class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-forest-600 text-paper-50 text-sm font-medium hover:bg-forest-700 shadow-sm transition-colors">
                Anar a la prestatgeria
            </a>
        </section>
    <?php else: ?>
        <!-- Barra de cerca i filtres -->
        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-3.5 sm:p-5 shadow-sm" aria-label="Filtres de cites">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 sm:gap-3">
                <div class="sm:col-span-6 relative">
                    <label for="quotes-search" class="sr-only">Cerca dins les cites</label>
                    <svg class="w-4 h-4 text-ink-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search"
                           id="quotes-search"
                           placeholder="Cerca per text de la cita, títol o autor..."
                           class="w-full pl-10 pr-4 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600 transition">
                </div>

                <div class="sm:col-span-4">
                    <label for="quotes-book-filter" class="sr-only">Filtrar per llibre</label>
                    <select id="quotes-book-filter"
                            class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600 transition">
                        <option value="">Tots els llibres (<?= count($quotedBooks) ?>)</option>
                        <?php foreach ($quotedBooks as $qb): ?>
                            <option value="<?= (int) $qb['id'] ?>">
                                <?= e($qb['title']) ?> (<?= (int) $qb['count'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="quotes-sort" class="sr-only">Ordenar cites</label>
                    <select id="quotes-sort"
                            class="w-full px-3 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600 transition">
                        <option value="recent">Més recents</option>
                        <option value="oldest">Més antigues</option>
                        <option value="book">Per llibre</option>
                    </select>
                </div>
            </div>

            <div id="quotes-filter-meta" class="hidden mt-3 pt-3 border-t border-paper-200 flex items-center justify-between text-xs text-ink-500">
                <span id="quotes-results-count"></span>
                <button type="button" id="quotes-reset-filters" class="text-forest-700 hover:text-forest-600 font-medium underline underline-offset-2">
                    Neteja els filtres
                </button>
            </div>
        </section>

        <!-- Llista de cites -->
        <section id="all-quotes-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
            <?php foreach ($quotes as $quote): ?>
                <?php
                $qId = (int) $quote['id'];
                $bId = (int) $quote['book_id'];
                $qText = (string) $quote['text'];
                $qPage = $quote['page'] !== null ? (int) $quote['page'] : null;
                $bTitle = (string) $quote['book_title'];
                $bAuthor = (string) $quote['book_author'];
                $bCover = $quote['book_cover_url'] !== null ? (string) $quote['book_cover_url'] : '';
                ?>
                <article
                    data-quote-card
                    data-quote-id="<?= $qId ?>"
                    data-book-id="<?= $bId ?>"
                    data-text="<?= e(mb_strtolower($qText, 'UTF-8')) ?>"
                    data-book-title="<?= e(mb_strtolower($bTitle, 'UTF-8')) ?>"
                    data-book-author="<?= e(mb_strtolower($bAuthor, 'UTF-8')) ?>"
                    data-created-at="<?= e((string) $quote['created_at']) ?>"
                    class="quote-card bg-paper-50 border border-paper-300/90 rounded-2xl sm:rounded-3xl pl-9 sm:pl-11 pr-4 sm:pr-6 py-4 sm:py-5 shadow-sm flex flex-col justify-between gap-4 break-words"
                >
                    <!-- Vista lectura -->
                    <div data-quote-view>
                        <p data-quote-text-display class="font-serif italic text-base sm:text-[18px] leading-relaxed text-ink-900 whitespace-pre-line"><?= e($qText) ?></p>
                    </div>

                    <!-- Formulari d'edició inline -->
                    <form data-quote-edit-form class="hidden space-y-2.5">
                        <textarea data-quote-edit-text
                                  rows="3"
                                  required
                                  class="w-full px-3 py-2 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 font-serif italic focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600"><?= e($qText) ?></textarea>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <label class="text-xs text-ink-500">Pàgina:</label>
                                <input type="number"
                                       data-quote-edit-page
                                       min="1"
                                       max="50000"
                                       value="<?= $qPage !== null ? $qPage : '' ?>"
                                       placeholder="Opcional"
                                       class="w-24 px-2.5 py-1 text-base sm:text-xs bg-paper-100 border border-paper-300 rounded-lg text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button"
                                        data-quote-edit-cancel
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

                    <!-- Peu amb referència al llibre i accions -->
                    <div class="pt-3 border-t border-paper-200 flex items-center justify-between gap-3">
                        <a href="/llibres/<?= $bId ?>" class="flex items-center gap-2.5 min-w-0 group">
                            <div class="w-8 h-12 rounded-md overflow-hidden bg-paper-200 shrink-0 book-cover-frame shadow-sm">
                                <?php if ($bCover !== ''): ?>
                                    <img src="<?= e($bCover) ?>" alt="<?= e($bTitle) ?>" loading="lazy" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full bg-gradient-to-br from-forest-700 to-forest-600"></div>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <p class="font-serif text-sm font-semibold text-ink-900 group-hover:text-forest-700 transition-colors truncate">
                                    <?= e($bTitle) ?>
                                </p>
                                <p class="text-xs text-ink-500 truncate">
                                    <?= e($bAuthor) ?>
                                    <span data-quote-page-display>
                                        <?php if ($qPage !== null): ?>
                                            · <span class="font-medium text-ink-700">pàg. <?= $qPage ?></span>
                                        <?php endif; ?>
                                    </span>
                                </p>
                            </div>
                        </a>

                        <div class="flex items-center gap-2 shrink-0 text-xs">
                            <button type="button"
                                    data-copy-quote
                                    title="Copiar cita"
                                    class="text-ink-400 hover:text-forest-700 transition-colors font-medium">
                                Copiar
                            </button>
                            <span class="text-paper-300">·</span>
                            <button type="button"
                                    data-edit-quote-btn
                                    class="text-ink-500 hover:text-forest-700 transition-colors font-medium">
                                Editar
                            </button>
                            <span class="text-paper-300">·</span>
                            <button type="button"
                                    data-delete-quote="<?= $qId ?>"
                                    class="text-ink-400 hover:text-terracotta-600 transition-colors font-medium">
                                Eliminar
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <section id="quotes-empty-filtered" class="hidden bg-paper-50 border border-paper-300 rounded-2xl p-10 text-center max-w-lg mx-auto">
            <p class="font-serif text-xl font-medium text-ink-900">Cap cita coincideix amb la cerca</p>
            <p class="text-sm text-ink-500 mt-1.5">Prova amb una altra paraula o selecciona tots els llibres.</p>
            <button type="button" id="quotes-empty-reset-btn"
                    class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-paper-200 text-ink-900 text-sm font-medium hover:bg-paper-300 transition-colors">
                Mostrar totes les cites
            </button>
        </section>
    <?php endif; ?>
</div>
