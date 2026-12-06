/**
 * Interactivitat de la pàgina de Cites (`/cites`):
 * - Cerca en temps real per text, títol o autor, filtre per llibre i ordenació.
 * - Edició inline de cites (`PUT /api/quotes/{id}`).
 * - Còpia ràpida al porta-retalls i eliminació (`DELETE /api/quotes/{id}`).
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const { apiRequest, showToast, escapeHtml } = window.NeusiiApp;

    const grid = document.getElementById('all-quotes-grid');
    if (!grid) return;

    const searchInput = document.getElementById('quotes-search');
    const bookFilter = document.getElementById('quotes-book-filter');
    const sortSelect = document.getElementById('quotes-sort');
    const filterMeta = document.getElementById('quotes-filter-meta');
    const resultsCount = document.getElementById('quotes-results-count');
    const resetBtn = document.getElementById('quotes-reset-filters');
    const emptyFiltered = document.getElementById('quotes-empty-filtered');
    const emptyResetBtn = document.getElementById('quotes-empty-reset-btn');
    const totalNumEl = document.getElementById('quotes-total-num');
    const totalWordEl = document.getElementById('quotes-total-word');

    function normalizeText(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function getCards() {
        return Array.from(grid.querySelectorAll('[data-quote-card]'));
    }

    function updateTotalPill() {
        const count = getCards().length;
        if (totalNumEl) totalNumEl.textContent = String(count);
        if (totalWordEl) totalWordEl.textContent = count === 1 ? 'cita guardada' : 'cites guardades';
    }

    function applyFiltersAndSort() {
        const cards = getCards();
        const query = normalizeText(searchInput?.value.trim() || '');
        const selectedBookId = bookFilter?.value || '';
        const sortBy = sortSelect?.value || 'recent';

        const visible = [];

        cards.forEach((card) => {
            const text = normalizeText(card.dataset.text || '');
            const title = normalizeText(card.dataset.bookTitle || '');
            const author = normalizeText(card.dataset.bookAuthor || '');
            const bId = card.dataset.bookId || '';

            let matches = true;
            if (selectedBookId !== '' && bId !== selectedBookId) {
                matches = false;
            }
            if (matches && query !== '') {
                if (!text.includes(query) && !title.includes(query) && !author.includes(query)) {
                    matches = false;
                }
            }

            card.classList.toggle('hidden', !matches);
            if (matches) visible.push(card);
        });

        visible.sort((a, b) => {
            if (sortBy === 'oldest') {
                const cmp = (a.dataset.createdAt || '').localeCompare(b.dataset.createdAt || '');
                return cmp !== 0 ? cmp : Number(a.dataset.quoteId || 0) - Number(b.dataset.quoteId || 0);
            }
            if (sortBy === 'book') {
                const cmp = (a.dataset.bookTitle || '').localeCompare(b.dataset.bookTitle || '', 'ca');
                return cmp !== 0 ? cmp : Number(b.dataset.quoteId || 0) - Number(a.dataset.quoteId || 0);
            }
            const cmp = (b.dataset.createdAt || '').localeCompare(a.dataset.createdAt || '');
            return cmp !== 0 ? cmp : Number(b.dataset.quoteId || 0) - Number(a.dataset.quoteId || 0);
        });

        visible.forEach((card) => grid.appendChild(card));

        const hasActiveFilter = query !== '' || selectedBookId !== '';
        if (filterMeta && resultsCount) {
            filterMeta.classList.toggle('hidden', !hasActiveFilter);
            resultsCount.textContent = visible.length === 1
                ? `Mostrant 1 cita de ${cards.length}`
                : `Mostrant ${visible.length} cites de ${cards.length}`;
        }

        emptyFiltered?.classList.toggle('hidden', visible.length > 0 || cards.length === 0);
        grid.classList.toggle('hidden', visible.length === 0);
    }

    function resetFilters() {
        if (searchInput) searchInput.value = '';
        if (bookFilter) bookFilter.value = '';
        if (sortSelect) sortSelect.value = 'recent';
        applyFiltersAndSort();
    }

    searchInput?.addEventListener('input', applyFiltersAndSort);
    bookFilter?.addEventListener('change', applyFiltersAndSort);
    sortSelect?.addEventListener('change', applyFiltersAndSort);
    resetBtn?.addEventListener('click', resetFilters);
    emptyResetBtn?.addEventListener('click', resetFilters);

    // Accions dins cada targeta: Copiar, Editar inline, Eliminar
    grid.addEventListener('click', async (event) => {
        const card = event.target.closest('[data-quote-card]');
        if (!card) return;

        // 1. Copiar cita
        const copyBtn = event.target.closest('[data-copy-quote]');
        if (copyBtn) {
            const textEl = card.querySelector('[data-quote-text-display]');
            const quoteText = textEl?.textContent?.trim() || '';
            const bookLink = card.querySelector('a[href^="/llibres/"]');
            const bookTitle = bookLink?.querySelector('p')?.textContent?.trim() || '';
            const formatted = bookTitle ? `«${quoteText}» — ${bookTitle}` : `«${quoteText}»`;

            try {
                await navigator.clipboard.writeText(formatted);
                showToast('Cita copiada al porta-retalls.');
            } catch (_) {
                showToast('No s’ha pogut copiar automàticament.', 'info');
            }
            return;
        }

        // 2. Obrir edició inline
        const editBtn = event.target.closest('[data-edit-quote-btn]');
        if (editBtn) {
            const viewEl = card.querySelector('[data-quote-view]');
            const formEl = card.querySelector('[data-quote-edit-form]');
            const textarea = card.querySelector('[data-quote-edit-text]');
            viewEl?.classList.add('hidden');
            formEl?.classList.remove('hidden');
            textarea?.focus();
            return;
        }

        // 3. Cancel·lar edició inline
        const cancelBtn = event.target.closest('[data-quote-edit-cancel]');
        if (cancelBtn) {
            const viewEl = card.querySelector('[data-quote-view]');
            const formEl = card.querySelector('[data-quote-edit-form]');
            const textEl = card.querySelector('[data-quote-text-display]');
            const textarea = card.querySelector('[data-quote-edit-text]');
            if (textarea && textEl) textarea.value = textEl.textContent || '';
            formEl?.classList.add('hidden');
            viewEl?.classList.remove('hidden');
            return;
        }

        // 4. Eliminar cita
        const deleteBtn = event.target.closest('[data-delete-quote]');
        if (deleteBtn) {
            const quoteId = deleteBtn.dataset.deleteQuote;
            if (!quoteId) return;
            if (!window.confirm('Vols eliminar aquesta cita?')) return;

            deleteBtn.disabled = true;
            try {
                await apiRequest(`/api/quotes/${encodeURIComponent(quoteId)}`, { method: 'DELETE' });
                card.remove();
                updateTotalPill();
                applyFiltersAndSort();
                showToast('Cita eliminada.');
                if (getCards().length === 0) {
                    setTimeout(() => window.location.reload(), 500);
                }
            } catch (err) {
                showToast(err.message, 'error');
                deleteBtn.disabled = false;
            }
        }
    });

    // Guardar edició inline (PUT /api/quotes/{id})
    grid.addEventListener('submit', async (event) => {
        const formEl = event.target.closest('[data-quote-edit-form]');
        if (!formEl) return;
        event.preventDefault();

        const card = formEl.closest('[data-quote-card]');
        const quoteId = card?.dataset.quoteId;
        if (!card || !quoteId) return;

        const textarea = formEl.querySelector('[data-quote-edit-text]');
        const pageInput = formEl.querySelector('[data-quote-edit-page]');
        const submitBtn = formEl.querySelector('button[type="submit"]');

        const nextText = textarea?.value.trim() || '';
        const nextPageRaw = pageInput?.value.trim() || '';
        if (nextText === '') {
            showToast('El text de la cita no pot estar buit.', 'info');
            return;
        }

        if (submitBtn) submitBtn.disabled = true;
        try {
            const res = await apiRequest(`/api/quotes/${encodeURIComponent(quoteId)}`, {
                method: 'PUT',
                body: JSON.stringify({
                    text: nextText,
                    page: nextPageRaw !== '' ? Number(nextPageRaw) : null,
                }),
            });

            const saved = res.quote || { text: nextText, page: nextPageRaw !== '' ? Number(nextPageRaw) : null };
            const textDisplay = card.querySelector('[data-quote-text-display]');
            const pageDisplay = card.querySelector('[data-quote-page-display]');
            const viewEl = card.querySelector('[data-quote-view]');

            if (textDisplay) textDisplay.textContent = saved.text;
            if (pageDisplay) {
                pageDisplay.innerHTML = saved.page !== null && saved.page !== undefined
                    ? ` · <span class="font-medium text-ink-700">pàg. ${escapeHtml(saved.page)}</span>`
                    : '';
            }
            card.dataset.text = saved.text.toLowerCase();
            formEl.classList.add('hidden');
            viewEl?.classList.remove('hidden');
            showToast('Cita actualitzada.');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
});
