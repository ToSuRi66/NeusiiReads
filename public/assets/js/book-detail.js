/**
 * Lògica interactiva de la fitxa detallada del llibre (`/llibres/{id}`):
 * - Canvi ràpid d'estat de lectura i puntuació amb mitges estrelles (`PATCH /api/books/{id}`).
 * - Edició ràpida inline de ressenya i notes (`PATCH /api/books/{id}`).
 * - Gestió de cites preferides (`POST /api/books/{id}/quotes` i `DELETE /api/quotes/{id}`).
 * - Eliminació del llibre amb modal de confirmació (`DELETE /api/books/{id}`).
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const { escapeHtml, formatRating, showToast, apiRequest, createStarPicker } = window.NeusiiApp;

    const pageEl = document.getElementById('book-detail-page');
    if (!pageEl) return;

    const bookId = Number(pageEl.dataset.bookId);

    const STATUS_STYLES = {
        LLEGINT: {
            label: 'Llegint',
            badge: 'bg-forest-50 text-forest-700 border-forest-200',
            dot: 'bg-forest-600',
        },
        LLEGIT: {
            label: 'Llegit',
            badge: 'bg-amber-50 text-amber-900 border-amber-200',
            dot: 'bg-amberstar-500',
        },
        PER_LLEGIR: {
            label: 'Per llegir',
            badge: 'bg-paper-200 text-ink-700 border-paper-300',
            dot: 'bg-ink-400',
        },
        ABANDONAT: {
            label: 'Abandonat',
            badge: 'bg-terracotta-50 text-terracotta-700 border-terracotta-200',
            dot: 'bg-terracotta-500',
        },
    };

    const quickStatusSelect = document.getElementById('quick-status-select');
    const detailStatusBadge = document.getElementById('detail-status-badge');
    let lastSavedStatus = quickStatusSelect?.value || 'PER_LLEGIR';

    quickStatusSelect?.addEventListener('change', async () => {
        const newStatus = quickStatusSelect.value;
        try {
            await apiRequest(`/api/books/${bookId}`, {
                method: 'PATCH',
                body: JSON.stringify({ status: newStatus }),
            });

            lastSavedStatus = newStatus;
            const meta = STATUS_STYLES[newStatus] || STATUS_STYLES.PER_LLEGIR;
            if (detailStatusBadge) {
                detailStatusBadge.className = `inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium border ${meta.badge}`;
                detailStatusBadge.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${meta.dot}"></span><span>${escapeHtml(meta.label)}</span>`;
            }
            showToast(`Estat actualitzat a «${meta.label}».`);
        } catch (err) {
            quickStatusSelect.value = lastSavedStatus;
            showToast(err.message, 'error');
        }
    });

    const detailStarPickerEl = document.getElementById('detail-star-picker');
    const detailRatingLabel = document.getElementById('detail-rating-label');

    if (detailStarPickerEl) {
        let lastSavedRating = detailStarPickerEl.dataset.initialRating !== ''
            ? Number(detailStarPickerEl.dataset.initialRating)
            : null;
        if (Number.isNaN(lastSavedRating)) lastSavedRating = null;

        const detailStarPicker = createStarPicker(detailStarPickerEl, {
            initialValue: lastSavedRating,
            sizeClass: 'w-6 h-6',
            onChange: async (newRating) => {
                try {
                    await apiRequest(`/api/books/${bookId}`, {
                        method: 'PATCH',
                        body: JSON.stringify({ rating: newRating }),
                    });
                    lastSavedRating = newRating;
                    if (detailRatingLabel) {
                        detailRatingLabel.textContent = newRating !== null
                            ? `${formatRating(newRating)} / 5`
                            : 'Sense nota';
                    }
                    showToast(
                        newRating !== null
                            ? `Puntuació guardada: ${formatRating(newRating)} estrelles.`
                            : 'Puntuació esborrada.'
                    );
                } catch (err) {
                    detailStarPicker.setValue(lastSavedRating);
                    showToast(err.message, 'error');
                }
            },
        });
    }

    function setupInlineSection({
        fieldName,
        toggleBtnId,
        displayId,
        formId,
        textareaId,
        cancelBtnId,
        emptyHtml,
        textClass,
        successMsg,
    }) {
        const toggleBtn = document.getElementById(toggleBtnId);
        const displayEl = document.getElementById(displayId);
        const inlineForm = document.getElementById(formId);
        const textarea = document.getElementById(textareaId);
        const cancelBtn = document.getElementById(cancelBtnId);

        if (!toggleBtn || !displayEl || !inlineForm || !textarea) return;

        let savedValue = textarea.value;

        function setEditing(isOpen) {
            displayEl.classList.toggle('hidden', isOpen);
            inlineForm.classList.toggle('hidden', !isOpen);
            toggleBtn.classList.toggle('hidden', isOpen);
            if (isOpen) {
                textarea.value = savedValue;
                textarea.focus();
            }
        }

        toggleBtn.addEventListener('click', () => setEditing(true));
        cancelBtn?.addEventListener('click', () => {
            textarea.value = savedValue;
            setEditing(false);
        });

        inlineForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const value = textarea.value.trim();

            try {
                await apiRequest(`/api/books/${bookId}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ [fieldName]: value }),
                });

                savedValue = value;
                textarea.value = value;
                if (value !== '') {
                    displayEl.innerHTML = `<div class="${textClass} whitespace-pre-line">${escapeHtml(value)}</div>`;
                } else {
                    displayEl.innerHTML = emptyHtml;
                }

                setEditing(false);
                showToast(successMsg);
            } catch (err) {
                showToast(err.message, 'error');
            }
        });
    }

    setupInlineSection({
        fieldName: 'review',
        toggleBtnId: 'toggle-review-edit-btn',
        displayId: 'review-display',
        formId: 'review-inline-form',
        textareaId: 'review-inline-textarea',
        cancelBtnId: 'cancel-review-edit-btn',
        emptyHtml: '<p class="text-sm text-ink-400 italic">Encara no has escrit cap ressenya per a aquest llibre. Clica «Editar» per anotar les teves impressions.</p>',
        textClass: 'text-[15px] leading-7 text-ink-700',
        successMsg: 'Ressenya guardada correctament.',
    });

    setupInlineSection({
        fieldName: 'notes',
        toggleBtnId: 'toggle-notes-edit-btn',
        displayId: 'notes-display',
        formId: 'notes-inline-form',
        textareaId: 'notes-inline-textarea',
        cancelBtnId: 'cancel-notes-edit-btn',
        emptyHtml: '<p class="text-sm text-ink-400 italic leading-8">Espai obert per a apunts ràpids, emocions, context de lectura o reflexions lliures.</p>',
        textClass: 'text-[15px] leading-8 text-ink-700',
        successMsg: 'Notes guardades correctament.',
    });

    const addQuoteForm = document.getElementById('add-quote-form');
    const newQuoteText = document.getElementById('new-quote-text');
    const newQuotePage = document.getElementById('new-quote-page');
    const addQuoteSubmit = document.getElementById('add-quote-submit');
    const quotesList = document.getElementById('quotes-list');
    const quotesEmptyMsg = document.getElementById('quotes-empty-msg');
    const quotesCountBadge = document.getElementById('quotes-count-badge');

    function updateQuotesCounter() {
        if (!quotesList) return;
        const count = quotesList.querySelectorAll('[data-quote-id]').length;
        if (quotesCountBadge) {
            quotesCountBadge.textContent = `${count} ${count === 1 ? 'cita' : 'cites'}`;
        }
        if (quotesEmptyMsg) {
            quotesEmptyMsg.classList.toggle('hidden', count > 0);
        }
    }

    function buildQuoteElement(quote) {
        const el = document.createElement('blockquote');
        el.dataset.quoteId = String(quote.id);
        el.className = 'quote-card bg-paper-100/90 border border-paper-300/80 rounded-2xl pl-10 pr-4 py-4';

        const pageHtml = quote.page !== null && quote.page !== undefined
            ? `<span class="px-2 py-0.5 rounded-md bg-paper-200 text-ink-700 font-medium">pàg. ${escapeHtml(quote.page)}</span>`
            : '<span>Fragment guardat</span>';

        el.innerHTML = `
            <p class="font-serif italic text-base sm:text-[17px] leading-relaxed text-ink-900 whitespace-pre-line">${escapeHtml(quote.text)}</p>
            <div class="mt-2.5 flex items-center justify-between gap-2 text-xs text-ink-400">
                <span>${pageHtml}</span>
                <button type="button" data-delete-quote="${escapeHtml(quote.id)}" class="text-ink-400 hover:text-terracotta-600 transition-colors font-medium">
                    Eliminar
                </button>
            </div>
        `;
        return el;
    }

    addQuoteForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = newQuoteText.value.trim();
        const pageVal = newQuotePage.value.trim();

        if (text === '') {
            showToast('Escriu el text de la cita abans de guardar-la.', 'info');
            return;
        }

        addQuoteSubmit.disabled = true;
        try {
            const res = await apiRequest(`/api/books/${bookId}/quotes`, {
                method: 'POST',
                body: JSON.stringify({
                    text,
                    page: pageVal !== '' ? Number(pageVal) : null,
                }),
            });

            const quoteEl = buildQuoteElement(res.quote);
            quotesList.prepend(quoteEl);
            newQuoteText.value = '';
            newQuotePage.value = '';
            updateQuotesCounter();
            showToast('Cita afegida al diari.');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            addQuoteSubmit.disabled = false;
        }
    });

    quotesList?.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-delete-quote]');
        if (!btn) return;

        const quoteId = btn.dataset.deleteQuote;
        if (!quoteId) return;

        btn.disabled = true;
        try {
            await apiRequest(`/api/quotes/${encodeURIComponent(quoteId)}`, {
                method: 'DELETE',
            });
            const card = quotesList.querySelector(`[data-quote-id="${quoteId}"]`);
            card?.remove();
            updateQuotesCounter();
            showToast('Cita eliminada.');
        } catch (err) {
            showToast(err.message, 'error');
            btn.disabled = false;
        }
    });

    const deleteModal = document.getElementById('delete-modal');
    const openDeleteBtn = document.getElementById('open-delete-modal-btn');
    const cancelDeleteBtn = document.getElementById('cancel-delete-btn');
    const confirmDeleteBtn = document.getElementById('confirm-delete-btn');

    function closeDeleteModal() {
        deleteModal?.classList.add('hidden');
    }

    openDeleteBtn?.addEventListener('click', () => {
        deleteModal?.classList.remove('hidden');
    });

    cancelDeleteBtn?.addEventListener('click', closeDeleteModal);

    deleteModal?.addEventListener('click', (event) => {
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && deleteModal && !deleteModal.classList.contains('hidden')) {
            closeDeleteModal();
        }
    });

    confirmDeleteBtn?.addEventListener('click', async () => {
        const originalText = confirmDeleteBtn.textContent;
        confirmDeleteBtn.disabled = true;
        confirmDeleteBtn.textContent = 'Movent a la paperera...';

        try {
            await apiRequest(`/api/books/${bookId}`, { method: 'DELETE' });
            window.location.href = '/';
        } catch (err) {
            showToast(err.message, 'error');
            confirmDeleteBtn.disabled = false;
            confirmDeleteBtn.textContent = originalText;
        }
    });
});
