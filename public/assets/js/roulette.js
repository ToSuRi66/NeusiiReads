/**
 * Lògica de la Ruleta «Què llegeixo ara?» (`#roulette-modal`):
 * - Carrega els candidats reals des de `GET /api/books/roulette` segons origen, gènere i extensió.
 * - Executa una animació ràpida de desacceleració passant per portades reals fins aturar-se al guanyador.
 * - Permet començar a llegir el llibre guanyador amb 1 clic (`PATCH /api/books/{id}`).
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const { escapeHtml, getLocalIsoDate, apiRequest, showToast } = window.NeusiiApp;

    const modal = document.getElementById('roulette-modal');
    if (!modal) return;

    const closeBtn = document.getElementById('roulette-close-btn');
    const poolSelect = document.getElementById('roulette-pool');
    const genreSelect = document.getElementById('roulette-genre');
    const lengthSelect = document.getElementById('roulette-length');
    const poolCountEl = document.getElementById('roulette-pool-count');
    const idleEl = document.getElementById('roulette-idle');
    const resultCard = document.getElementById('roulette-result-card');
    const spinBtn = document.getElementById('roulette-spin-btn');
    const winnerActions = document.getElementById('roulette-winner-actions');
    const startReadingBtn = document.getElementById('roulette-start-reading-btn');
    const openLink = document.getElementById('roulette-open-link');

    let candidates = [];
    let isSpinning = false;
    let lastWinnerId = null;
    let currentWinner = null;
    let spinTimeouts = [];

    function clearSpinTimers() {
        spinTimeouts.forEach((t) => clearTimeout(t));
        spinTimeouts = [];
        isSpinning = false;
    }

    function renderBookPreview(book, isFinal = false) {
        if (!resultCard) return;
        const coverHtml = book.cover_url
            ? `<img src="${escapeHtml(book.cover_url)}" alt="${escapeHtml(book.title)}" class="w-full h-full object-cover">`
            : `<div class="w-full h-full bg-gradient-to-br from-forest-700 to-forest-600 text-paper-50 p-2 flex flex-col justify-end">
                   <span class="font-serif text-[10px] font-semibold leading-tight line-clamp-3">${escapeHtml(book.title)}</span>
               </div>`;

        const metaParts = [
            book.format_label || '',
            book.page_count ? `${book.page_count} pàg.` : '',
            book.is_owned ? (book.shelf_location ? `A casa (${book.shelf_location})` : 'A casa') : '',
        ].filter(Boolean);

        const genresHtml = Array.isArray(book.genres) && book.genres.length > 0
            ? `<div class="flex flex-wrap gap-1 mt-2">
                   ${book.genres.slice(0, 3).map((g) => `<span class="text-[10px] px-2 py-0.5 rounded-md bg-paper-200 text-ink-600 font-medium">${escapeHtml(g)}</span>`).join('')}
               </div>`
            : '';

        const seriesBadgeHtml = book.series_started
            ? `<span class="inline-block text-[10px] font-semibold text-amber-900 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">Saga començada · ${Number(book.series_read_count || 0)} ${Number(book.series_read_count || 0) === 1 ? 'llegit' : 'llegits'}</span>`
            : '';

        const headerBadges = [
            isFinal ? '<span class="inline-block text-[10px] uppercase tracking-wider font-bold text-forest-700 bg-forest-50 border border-forest-200 px-2 py-0.5 rounded-full">Pròxima lectura!</span>' : '',
            seriesBadgeHtml,
        ].filter(Boolean).join(' ');

        resultCard.className = `w-full flex items-center gap-4 ${isFinal ? 'roulette-winner-pop' : ''}`;
        resultCard.innerHTML = `
            <div class="w-20 sm:w-24 aspect-[2/3] rounded-xl overflow-hidden bg-paper-200 book-cover-frame shrink-0 shadow-md">
                ${coverHtml}
            </div>
            <div class="min-w-0 flex-1">
                ${headerBadges ? `<div class="flex flex-wrap items-center gap-1.5 mb-1">${headerBadges}</div>` : ''}
                ${book.series_label ? `<p class="text-[11px] font-medium text-forest-700 truncate">${escapeHtml(book.series_label)}</p>` : ''}
                <h3 class="font-serif text-lg sm:text-xl font-semibold text-ink-900 leading-snug line-clamp-2">${escapeHtml(book.title)}</h3>
                <p class="text-xs sm:text-sm text-ink-500 truncate mt-0.5">${escapeHtml(book.author)}</p>
                ${metaParts.length > 0 ? `<p class="text-[11px] text-ink-400 mt-1.5 truncate">${escapeHtml(metaParts.join(' · '))}</p>` : ''}
                ${genresHtml}
            </div>
        `;
    }

    function updateGenreOptions(availableGenres) {
        if (!genreSelect) return;
        const previous = genreSelect.value;
        genreSelect.innerHTML = '<option value="">Qualsevol</option>';
        availableGenres.forEach((g) => {
            const opt = document.createElement('option');
            opt.value = g.toLowerCase();
            opt.textContent = g;
            if (opt.value === previous) opt.selected = true;
            genreSelect.appendChild(opt);
        });
    }

    async function loadCandidates(preserveGenres = false) {
        clearSpinTimers();
        currentWinner = null;
        winnerActions?.classList.add('hidden');
        resultCard?.classList.add('hidden');
        idleEl?.classList.remove('hidden');

        if (poolCountEl) poolCountEl.textContent = 'Buscant llibres candidats...';
        if (spinBtn) spinBtn.disabled = true;

        try {
            const params = new URLSearchParams({
                pool: poolSelect?.value || 'to_read',
                genre: genreSelect?.value || '',
                length: lengthSelect?.value || '',
            });
            const data = await apiRequest(`/api/books/roulette?${params.toString()}`);
            candidates = Array.isArray(data.candidates) ? data.candidates : [];
            const skippedSeries = Number(data.skipped_series_count || 0);
            const skippedNote = skippedSeries > 0
                ? (skippedSeries === 1
                    ? ' (1 volum posterior de saga omès)'
                    : ` (${skippedSeries} volums posteriors de sagues omesos)`)
                : '';

            if (!preserveGenres && Array.isArray(data.available_genres)) {
                updateGenreOptions(data.available_genres);
            }

            if (candidates.length === 0) {
                if (poolCountEl) poolCountEl.textContent = `No hi ha cap llibre candidat amb aquests filtres${skippedNote}.`;
                if (spinBtn) {
                    spinBtn.disabled = true;
                    spinBtn.textContent = 'Sense candidats';
                }
            } else {
                if (poolCountEl) {
                    poolCountEl.textContent = candidates.length === 1
                        ? `Hi ha 1 llibre candidat amb aquests filtres${skippedNote}.`
                        : `Hi ha ${candidates.length} llibres candidats amb aquests filtres${skippedNote}.`;
                }
                if (spinBtn) {
                    spinBtn.disabled = false;
                    spinBtn.textContent = 'Girar la ruleta!';
                }
            }
        } catch (err) {
            if (poolCountEl) poolCountEl.textContent = err.message || 'Error carregant candidats.';
        }
    }

    function pickRandomWinner() {
        if (candidates.length === 0) return null;
        if (candidates.length === 1) return candidates[0];
        const filtered = candidates.filter((c) => c.id !== lastWinnerId);
        const pool = filtered.length > 0 ? filtered : candidates;
        return pool[Math.floor(Math.random() * pool.length)];
    }

    function spinRoulette() {
        if (isSpinning || candidates.length === 0) return;

        clearSpinTimers();
        isSpinning = true;
        currentWinner = null;
        winnerActions?.classList.add('hidden');
        idleEl?.classList.add('hidden');
        resultCard?.classList.remove('hidden');

        if (spinBtn) {
            spinBtn.disabled = true;
            spinBtn.textContent = 'Girant...';
        }

        const winner = pickRandomWinner();
        if (!winner) {
            isSpinning = false;
            return;
        }

        // Si només hi ha 1 candidat, el mostrem directament amb l'efecte guanyador
        const steps = candidates.length === 1 ? [120] : [55, 65, 75, 85, 100, 120, 145, 175, 220, 270];
        let elapsed = 0;

        steps.forEach((delay, idx) => {
            elapsed += delay;
            const isLast = idx === steps.length - 1;
            const t = setTimeout(() => {
                if (isLast) {
                    isSpinning = false;
                    lastWinnerId = winner.id;
                    currentWinner = winner;
                    renderBookPreview(winner, true);
                    if (openLink) openLink.href = `/llibres/${encodeURIComponent(winner.id)}`;
                    winnerActions?.classList.remove('hidden');
                    if (spinBtn) {
                        spinBtn.disabled = false;
                        spinBtn.textContent = candidates.length > 1 ? 'Tornar a girar' : 'Girar la ruleta!';
                    }
                } else {
                    const randomSample = candidates[Math.floor(Math.random() * candidates.length)];
                    renderBookPreview(randomSample, false);
                }
            }, elapsed);
            spinTimeouts.push(t);
        });
    }

    function openRouletteModal(defaultPool) {
        if (poolSelect && defaultPool) {
            poolSelect.value = defaultPool;
        }
        if (genreSelect) genreSelect.value = '';
        if (lengthSelect) lengthSelect.value = '';
        lastWinnerId = null;
        modal.classList.remove('hidden');
        loadCandidates(false);
    }

    function closeRouletteModal() {
        clearSpinTimers();
        modal.classList.add('hidden');
    }

    document.querySelectorAll('[data-open-roulette]').forEach((btn) => {
        btn.addEventListener('click', () => {
            openRouletteModal(btn.dataset.openRoulette || 'to_read');
        });
    });

    closeBtn?.addEventListener('click', closeRouletteModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeRouletteModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeRouletteModal();
        }
    });

    poolSelect?.addEventListener('change', () => {
        if (genreSelect) genreSelect.value = '';
        loadCandidates(false);
    });
    genreSelect?.addEventListener('change', () => loadCandidates(true));
    lengthSelect?.addEventListener('change', () => loadCandidates(true));
    spinBtn?.addEventListener('click', spinRoulette);

    startReadingBtn?.addEventListener('click', async () => {
        if (!currentWinner) return;
        startReadingBtn.disabled = true;
        startReadingBtn.textContent = 'Activant...';
        try {
            await apiRequest(`/api/books/${encodeURIComponent(currentWinner.id)}`, {
                method: 'PATCH',
                body: JSON.stringify({
                    status: 'LLEGINT',
                    start_date: getLocalIsoDate(0),
                }),
            });
            showToast(`Bona lectura amb «${currentWinner.title}»!`);
            window.location.href = `/llibres/${encodeURIComponent(currentWinner.id)}`;
        } catch (err) {
            showToast(err.message, 'error');
            startReadingBtn.disabled = false;
            startReadingBtn.textContent = 'Començar ara';
        }
    });
});
