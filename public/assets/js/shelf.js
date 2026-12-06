/**
 * Lògica de la vista principal (Prestatgeria):
 * Filtratge instantani en temps real per estat, cerca (títol/autor), gènere, puntuació i ordenació.
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    // --- Repte anual de lectura (edició inline a la targeta) ---
    const goalCard = document.getElementById('annual-goal-card');
    const editGoalBtn = document.getElementById('edit-goal-btn');
    const goalForm = document.getElementById('goal-inline-form');
    const goalInput = document.getElementById('goal-target-input');
    const cancelGoalBtn = document.getElementById('cancel-goal-btn');
    const goalTargetInline = document.getElementById('goal-target-inline');
    const goalProgressWrap = document.getElementById('goal-progress-wrap');
    const goalProgressBar = document.getElementById('goal-progress-bar');
    const goalProgressLabel = document.getElementById('goal-progress-label');
    const goalEmptySubtitle = document.getElementById('goal-empty-subtitle');

    if (goalCard && editGoalBtn && goalForm && goalInput) {
        const goalYear = Number(goalCard.dataset.goalYear);
        const readCount = Number(goalCard.dataset.readCount || 0);

        function updateGoalUI(target) {
            const hasGoal = target !== null && target > 0;
            goalCard.dataset.goalTarget = hasGoal ? String(target) : '';
            editGoalBtn.textContent = hasGoal ? 'Repte' : '+ Repte';
            if (goalTargetInline) {
                goalTargetInline.textContent = hasGoal ? `/ ${target}` : '';
                goalTargetInline.classList.toggle('hidden', !hasGoal);
            }
            if (goalProgressWrap && goalProgressBar && goalProgressLabel) {
                goalProgressWrap.classList.toggle('hidden', !hasGoal);
                if (hasGoal) {
                    const pct = Math.min(100, Math.round((readCount / target) * 100));
                    goalProgressBar.style.width = `${pct}%`;
                    goalProgressLabel.textContent =
                        readCount >= target
                            ? `Repte aconseguit! (${pct}%)`
                            : `${pct}% del repte anual`;
                }
            }
            goalEmptySubtitle?.classList.toggle('hidden', hasGoal);
        }

        editGoalBtn.addEventListener('click', () => {
            goalForm.classList.toggle('hidden');
            if (!goalForm.classList.contains('hidden')) {
                goalInput.value = goalCard.dataset.goalTarget || '';
                goalInput.focus();
                goalInput.select();
            }
        });

        cancelGoalBtn?.addEventListener('click', () => {
            goalForm.classList.add('hidden');
        });

        goalForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const rawVal = goalInput.value.trim();
            const payload = { target_books: rawVal !== '' ? Number(rawVal) : null };

            try {
                const res = await window.NeusiiApp.apiRequest(`/api/goals/${goalYear}`, {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                });
                updateGoalUI(res.target_books ?? null);
                goalForm.classList.add('hidden');
                window.NeusiiApp.showToast(res.message || 'Repte actualitzat.');
            } catch (err) {
                window.NeusiiApp.showToast(err.message, 'error');
            }
        });
    }

    const grid = document.getElementById('books-grid');
    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll('[data-book-card]'));
    const statusPills = Array.from(document.querySelectorAll('[data-status-filter]'));
    const searchInput = document.getElementById('shelf-search');
    const genreSelect = document.getElementById('shelf-genre');
    const seriesSelect = document.getElementById('shelf-series');
    const ratingSelect = document.getElementById('shelf-rating');
    const sortSelect = document.getElementById('shelf-sort');

    const filterMeta = document.getElementById('shelf-filter-meta');
    const resultsCount = document.getElementById('shelf-results-count');
    const resetBtn = document.getElementById('shelf-reset-filters');
    const emptyFiltered = document.getElementById('shelf-empty-filtered');
    const emptyResetBtn = document.getElementById('shelf-empty-reset-btn');

    let activeStatus = 'ALL';

    function normalizeText(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function updateActivePillUI() {
        statusPills.forEach((pill) => {
            const isSelected = pill.dataset.statusFilter === activeStatus;
            pill.classList.toggle('bg-forest-600', isSelected);
            pill.classList.toggle('text-paper-50', isSelected);
            pill.classList.toggle('border-forest-600', isSelected);

            pill.classList.toggle('bg-paper-100', !isSelected);
            pill.classList.toggle('text-ink-700', !isSelected);
            pill.classList.toggle('border-paper-300', !isSelected);
            pill.classList.toggle('hover:bg-paper-200', !isSelected);

            const countEl = pill.querySelector('[data-pill-count]');
            if (countEl) {
                countEl.classList.toggle('bg-paper-50/20', isSelected);
                countEl.classList.toggle('text-paper-50', isSelected);
                countEl.classList.toggle('bg-paper-200', !isSelected);
                countEl.classList.toggle('text-ink-500', !isSelected);
            }
        });
    }

    function applyFiltersAndSort() {
        const query = normalizeText(searchInput?.value.trim() || '');
        const selectedGenre = (genreSelect?.value || '').toLowerCase();
        const selectedSeries = (seriesSelect?.value || '').toLowerCase();
        const selectedRating = ratingSelect?.value || '';
        const sortBy = sortSelect?.value || 'recent';

        const visibleCards = [];

        cards.forEach((card) => {
            const cardStatus = card.dataset.status || '';
            const cardTitle = normalizeText(card.dataset.title || '');
            const cardAuthor = normalizeText(card.dataset.author || '');
            const cardSeriesRaw = (card.dataset.series || '').toLowerCase();
            const cardSeriesNorm = normalizeText(cardSeriesRaw);
            const cardGenres = (card.dataset.genres || '').split('|').filter(Boolean);
            const cardRatingRaw = card.dataset.rating || '';
            const cardRating = cardRatingRaw !== '' ? Number(cardRatingRaw) : null;

            let matches = true;

            if (activeStatus !== 'ALL' && cardStatus !== activeStatus) {
                matches = false;
            }

            if (matches && query !== '') {
                const textMatch = cardTitle.includes(query) || cardAuthor.includes(query) || cardSeriesNorm.includes(query);
                if (!textMatch) matches = false;
            }

            if (matches && selectedGenre !== '') {
                if (!cardGenres.includes(selectedGenre)) matches = false;
            }

            if (matches && selectedSeries !== '') {
                if (cardSeriesRaw !== selectedSeries) matches = false;
            }

            if (matches && selectedRating !== '') {
                if (selectedRating === 'UNRATED') {
                    if (cardRating !== null) matches = false;
                } else {
                    const minRating = Number(selectedRating);
                    if (cardRating === null || cardRating < minRating) matches = false;
                }
            }

            card.classList.toggle('hidden', !matches);
            if (matches) {
                visibleCards.push(card);
            }
        });

        visibleCards.sort((a, b) => {
            if (sortBy === 'series') {
                const sA = a.dataset.series || '';
                const sB = b.dataset.series || '';
                if (sA !== '' && sB === '') return -1;
                if (sA === '' && sB !== '') return 1;
                const seriesCmp = sA.localeCompare(sB, 'ca');
                if (seriesCmp !== 0) return seriesCmp;
                const nA = a.dataset.seriesNumber !== '' ? Number(a.dataset.seriesNumber) : 999999;
                const nB = b.dataset.seriesNumber !== '' ? Number(b.dataset.seriesNumber) : 999999;
                if (nA !== nB) return nA - nB;
                return (a.dataset.title || '').localeCompare(b.dataset.title || '', 'ca');
            }
            if (sortBy === 'title') {
                return (a.dataset.title || '').localeCompare(b.dataset.title || '', 'ca');
            }
            if (sortBy === 'author') {
                return (a.dataset.author || '').localeCompare(b.dataset.author || '', 'ca');
            }
            if (sortBy === 'rating') {
                const rA = a.dataset.rating !== '' ? Number(a.dataset.rating) : -1;
                const rB = b.dataset.rating !== '' ? Number(b.dataset.rating) : -1;
                return rB - rA;
            }
            if (sortBy === 'end_date') {
                const dA = a.dataset.endDate || '0000-00-00';
                const dB = b.dataset.endDate || '0000-00-00';
                return dB.localeCompare(dA);
            }
            const dateCmp = (b.dataset.updatedAt || '').localeCompare(a.dataset.updatedAt || '');
            if (dateCmp !== 0) return dateCmp;
            return Number(b.dataset.id || 0) - Number(a.dataset.id || 0);
        });

        visibleCards.forEach((card) => grid.appendChild(card));

        const hasActiveFilter =
            activeStatus !== 'ALL' ||
            query !== '' ||
            selectedGenre !== '' ||
            selectedSeries !== '' ||
            selectedRating !== '';

        if (filterMeta && resultsCount) {
            filterMeta.classList.toggle('hidden', !hasActiveFilter);
            const total = cards.length;
            const shown = visibleCards.length;
            resultsCount.textContent =
                shown === 1
                    ? `Mostrant 1 llibre de ${total}`
                    : `Mostrant ${shown} llibres de ${total}`;
        }

        if (emptyFiltered) {
            emptyFiltered.classList.toggle('hidden', visibleCards.length > 0);
        }
        grid.classList.toggle('hidden', visibleCards.length === 0);
    }

    function resetAllFilters() {
        activeStatus = 'ALL';
        if (searchInput) searchInput.value = '';
        if (genreSelect) genreSelect.value = '';
        if (seriesSelect) seriesSelect.value = '';
        if (ratingSelect) ratingSelect.value = '';
        if (sortSelect) sortSelect.value = 'recent';
        if (window.location.search.includes('saga=')) {
            window.history.replaceState({}, '', '/');
        }
        updateActivePillUI();
        applyFiltersAndSort();
    }

    statusPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            activeStatus = pill.dataset.statusFilter || 'ALL';
            updateActivePillUI();
            applyFiltersAndSort();
        });
    });

    searchInput?.addEventListener('input', applyFiltersAndSort);
    genreSelect?.addEventListener('change', applyFiltersAndSort);
    seriesSelect?.addEventListener('change', applyFiltersAndSort);
    ratingSelect?.addEventListener('change', applyFiltersAndSort);
    sortSelect?.addEventListener('change', applyFiltersAndSort);
    resetBtn?.addEventListener('click', resetAllFilters);
    emptyResetBtn?.addEventListener('click', resetAllFilters);

    // Pre-filtre per saga des de la URL (ex: /?saga=L'arxiu+de+les+tempestes)
    try {
        const urlParams = new URLSearchParams(window.location.search);
        const sagaParam = (urlParams.get('saga') || '').trim().toLowerCase();
        if (sagaParam !== '' && seriesSelect) {
            const matchingOption = Array.from(seriesSelect.options).find((opt) => opt.value === sagaParam);
            if (matchingOption) {
                seriesSelect.value = sagaParam;
                if (sortSelect) sortSelect.value = 'series';
                applyFiltersAndSort();
            }
        }
    } catch (_) {}

    // --- Cita aleatòria: botó "Altra" per refrescar sense recarregar ---
    const randomQuoteCard = document.getElementById('random-quote-card');
    const randomQuoteRefreshBtn = document.getElementById('random-quote-refresh-btn');
    const randomQuoteText = document.getElementById('random-quote-text');
    const randomQuoteSource = document.getElementById('random-quote-source');

    randomQuoteRefreshBtn?.addEventListener('click', async () => {
        const currentId = randomQuoteCard?.dataset.quoteId || '';
        randomQuoteRefreshBtn.disabled = true;
        try {
            const res = await window.NeusiiApp.apiRequest(`/api/quotes/random?exclude=${encodeURIComponent(currentId)}`);
            const q = res.quote;
            if (q && randomQuoteCard && randomQuoteText && randomQuoteSource) {
                const { escapeHtml } = window.NeusiiApp;
                randomQuoteCard.dataset.quoteId = String(q.id);
                randomQuoteText.textContent = q.text;
                const pagePart = q.page !== null && q.page !== undefined
                    ? ` <span class="text-ink-400">(pàg. ${escapeHtml(q.page)})</span>`
                    : '';
                randomQuoteSource.innerHTML =
                    `<a href="/llibres/${escapeHtml(q.book_id)}" class="font-medium text-forest-700 hover:underline">${escapeHtml(q.book_title)}</a>`
                    + ` <span>· ${escapeHtml(q.book_author)}</span>${pagePart}`;
            }
        } catch (err) {
            window.NeusiiApp.showToast(err.message || 'No s’ha pogut carregar una altra cita.', 'error');
        } finally {
            randomQuoteRefreshBtn.disabled = false;
        }
    });

    // --- Interruptor de vista Graella / Llista compacta ---
    const VIEW_STORAGE_KEY = 'neusiireads_shelf_view';
    const viewButtons = Array.from(document.querySelectorAll('[data-shelf-view]'));

    function applyShelfView(mode) {
        const isList = mode === 'list';
        grid.classList.toggle('shelf-list-view', isList);

        viewButtons.forEach((btn) => {
            const active = btn.dataset.shelfView === (isList ? 'list' : 'grid');
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.className = active
                ? 'p-1.5 rounded-lg text-paper-50 bg-forest-600 shadow-sm transition-colors'
                : 'p-1.5 rounded-lg text-ink-500 hover:text-ink-900 transition-colors';
        });

        try {
            localStorage.setItem(VIEW_STORAGE_KEY, isList ? 'list' : 'grid');
        } catch (_) {}
    }

    if (viewButtons.length > 0) {
        let savedView = 'grid';
        try {
            if (localStorage.getItem(VIEW_STORAGE_KEY) === 'list') {
                savedView = 'list';
            }
        } catch (_) {}
        applyShelfView(savedView);

        viewButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                applyShelfView(btn.dataset.shelfView || 'grid');
            });
        });
    }

    // --- Recordatori discret de còpia externa (.zip) amb ajornament de 7 dies ---
    const reminderBanner = document.getElementById('backup-reminder-banner');
    const reminderDismiss = document.getElementById('backup-reminder-dismiss');
    const reminderDownload = document.getElementById('backup-reminder-download');
    const SNOOZE_KEY = 'neusiireads_backup_reminder_snooze_until';

    if (reminderBanner) {
        let snoozed = false;
        try {
            const until = Number(localStorage.getItem(SNOOZE_KEY) || 0);
            if (until > Date.now()) {
                snoozed = true;
            }
        } catch (_) {}

        if (!snoozed) {
            reminderBanner.classList.remove('hidden');
        }

        reminderDismiss?.addEventListener('click', () => {
            reminderBanner.classList.add('hidden');
            try {
                const sevenDaysMs = 7 * 24 * 60 * 60 * 1000;
                localStorage.setItem(SNOOZE_KEY, String(Date.now() + sevenDaysMs));
            } catch (_) {}
        });

        reminderDownload?.addEventListener('click', () => {
            reminderBanner.classList.add('hidden');
        });
    }
});
