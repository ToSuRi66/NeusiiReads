/**
 * Lògica interactiva de la fitxa detallada del llibre (`/llibres/{id}`):
 * - Canvi ràpid d'estat de lectura i puntuació amb mitges estrelles (`PATCH /api/books/{id}`).
 * - Edició ràpida inline de ressenya i notes (`PATCH /api/books/{id}`).
 * - Gestió de cites preferides (`POST /api/books/{id}/quotes` i `DELETE /api/quotes/{id}`).
 * - Eliminació del llibre amb modal de confirmació (`DELETE /api/books/{id}`).
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const { escapeHtml, formatRating, getLocalIsoDate, showToast, apiRequest, createStarPicker } = window.NeusiiApp;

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
        DESITJAT: {
            label: 'Desitjat',
            badge: 'bg-rose-50 text-rose-700 border-rose-200',
            dot: 'bg-rose-500',
        },
    };

    const quickStatusGroup = document.getElementById('quick-status-group');
    const quickStatusBtns = Array.from(document.querySelectorAll('[data-quick-status]'));
    const detailStatusBadge = document.getElementById('detail-status-badge');
    const progressSection = document.getElementById('reading-progress-section');
    const quickCurrentPageInput = document.getElementById('quick-current-page');
    const detailProgressBar = document.getElementById('detail-progress-bar');
    const detailProgressPercent = document.getElementById('detail-progress-percent');
    const progressSaveStatus = document.getElementById('progress-save-status');
    let lastSavedStatus = quickStatusGroup?.dataset.currentStatus || 'PER_LLEGIR';

    function renderQuickStatusButtons(selectedStatus) {
        quickStatusBtns.forEach((btn) => {
            const isSelected = btn.dataset.quickStatus === selectedStatus;
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            const activeCls = btn.dataset.activeClass || '';
            const inactiveCls = btn.dataset.inactiveClass || '';
            const spanCls = btn.dataset.spanClass || '';
            btn.className = `inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border transition-all ${spanCls} ${isSelected ? activeCls : inactiveCls}`;

            const dot = btn.querySelector('[data-status-dot]');
            if (dot) {
                dot.className = `w-2 h-2 rounded-full shrink-0 ${isSelected ? 'bg-paper-50' : (btn.dataset.dotClass || '')}`;
            }
        });
    }

    const quickStartDateInput = document.getElementById('quick-start-date');
    const quickEndDateInput = document.getElementById('quick-end-date');
    const savedDates = {
        start_date: quickStartDateInput?.value || '',
        end_date: quickEndDateInput?.value || '',
    };

    function getQuickDateInput(field) {
        return field === 'start_date' ? quickStartDateInput : quickEndDateInput;
    }

    function syncQuickDateClear(field) {
        const input = getQuickDateInput(field);
        const clearBtn = document.querySelector(`[data-quick-date-clear="${field}"]`);
        if (input && clearBtn) {
            clearBtn.classList.toggle('hidden', input.value.trim() === '');
        }
    }

    async function saveQuickDate(field, nextValue) {
        const input = getQuickDateInput(field);
        if (!input) return;
        const normalized = String(nextValue || '').trim();
        if (normalized === savedDates[field]) return;

        input.value = normalized;
        syncQuickDateClear(field);

        try {
            await apiRequest(`/api/books/${bookId}`, {
                method: 'PATCH',
                body: JSON.stringify({ [field]: normalized !== '' ? normalized : null }),
            });
            savedDates[field] = normalized;
            showToast(
                normalized !== ''
                    ? (field === 'start_date' ? "Data d'inici guardada." : 'Data de finalització guardada.')
                    : 'Data esborrada.'
            );
        } catch (err) {
            input.value = savedDates[field];
            syncQuickDateClear(field);
            showToast(err.message, 'error');
        }
    }

    quickStartDateInput?.addEventListener('change', () => saveQuickDate('start_date', quickStartDateInput.value));
    quickEndDateInput?.addEventListener('change', () => saveQuickDate('end_date', quickEndDateInput.value));

    document.querySelectorAll('[data-quick-date-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const field = btn.dataset.quickDateField;
            const offset = Number(btn.dataset.quickDatePreset || 0);
            if (field) saveQuickDate(field, getLocalIsoDate(offset));
        });
    });

    document.querySelectorAll('[data-quick-date-clear]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const field = btn.dataset.quickDateClear;
            if (field) saveQuickDate(field, '');
        });
    });

    quickStatusBtns.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const newStatus = btn.dataset.quickStatus;
            if (!newStatus || newStatus === lastSavedStatus) return;

            const patchPayload = { status: newStatus };
            const today = getLocalIsoDate(0);
            let autoFilledField = null;

            if (newStatus === 'LLEGINT' && savedDates.start_date === '') {
                patchPayload.start_date = today;
                autoFilledField = 'start_date';
            } else if (
                newStatus === 'LLEGIT' &&
                savedDates.end_date === '' &&
                (savedDates.start_date === '' || savedDates.start_date <= today)
            ) {
                patchPayload.end_date = today;
                autoFilledField = 'end_date';
            }

            renderQuickStatusButtons(newStatus);
            try {
                await apiRequest(`/api/books/${bookId}`, {
                    method: 'PATCH',
                    body: JSON.stringify(patchPayload),
                });

                lastSavedStatus = newStatus;
                if (quickStatusGroup) quickStatusGroup.dataset.currentStatus = newStatus;
                if (progressSection) {
                    progressSection.classList.toggle('hidden', newStatus !== 'LLEGINT');
                }
                const rereadBtnInline = document.getElementById('start-reread-btn');
                if (rereadBtnInline) {
                    rereadBtnInline.classList.toggle('hidden', newStatus !== 'LLEGIT');
                }

                if (autoFilledField) {
                    savedDates[autoFilledField] = today;
                    const input = getQuickDateInput(autoFilledField);
                    if (input) input.value = today;
                    syncQuickDateClear(autoFilledField);
                }

                const meta = STATUS_STYLES[newStatus] || STATUS_STYLES.PER_LLEGIR;
                if (detailStatusBadge) {
                    detailStatusBadge.className = `inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium border ${meta.badge}`;
                    detailStatusBadge.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${meta.dot}"></span><span>${escapeHtml(meta.label)}</span>`;
                }

                const dateHint = autoFilledField === 'start_date'
                    ? " (inici: avui)"
                    : autoFilledField === 'end_date'
                        ? ' (finalització: avui)'
                        : '';
                showToast(`Estat actualitzat a «${meta.label}»${dateHint}.`);
            } catch (err) {
                renderQuickStatusButtons(lastSavedStatus);
                showToast(err.message, 'error');
            }
        });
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
        statusId,
        emptyHtml,
        textClass,
    }) {
        const toggleBtn = document.getElementById(toggleBtnId);
        const displayEl = document.getElementById(displayId);
        const inlineForm = document.getElementById(formId);
        const textarea = document.getElementById(textareaId);
        const statusEl = document.getElementById(statusId);

        if (!toggleBtn || !displayEl || !inlineForm || !textarea) return;

        let savedValue = textarea.value.trim();
        let debounceTimer = null;
        let hideStatusTimer = null;
        let isSaving = false;
        let needsFollowUpSave = false;

        function setStatus(state, text = '') {
            if (!statusEl) return;
            clearTimeout(hideStatusTimer);
            statusEl.textContent = text;
            statusEl.className = 'text-xs font-medium transition-opacity ' + (
                state === 'saved'
                    ? 'text-forest-600'
                    : state === 'error'
                        ? 'text-terracotta-600'
                        : 'text-ink-400'
            );
            if (state === 'saved') {
                hideStatusTimer = setTimeout(() => {
                    if (statusEl.textContent === text) {
                        statusEl.textContent = '';
                    }
                }, 2600);
            }
        }

        function autoResize() {
            textarea.style.height = 'auto';
            textarea.style.height = `${Math.max(textarea.scrollHeight, 130)}px`;
        }

        function updateDisplay(value) {
            if (value !== '') {
                displayEl.innerHTML = `<div class="${textClass} whitespace-pre-line">${escapeHtml(value)}</div>`;
            } else {
                displayEl.innerHTML = emptyHtml;
            }
        }

        async function persistValue() {
            const value = textarea.value.trim();
            if (value === savedValue) {
                return true;
            }

            if (isSaving) {
                needsFollowUpSave = true;
                return true;
            }

            isSaving = true;
            setStatus('saving', 'Guardant...');

            try {
                await apiRequest(`/api/books/${bookId}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ [fieldName]: value }),
                });

                savedValue = value;
                updateDisplay(value);

                if (textarea.value.trim() === savedValue) {
                    setStatus('saved', 'Guardat');
                }
                return true;
            } catch (err) {
                setStatus('error', 'Error en guardar');
                showToast(err.message, 'error');
                return false;
            } finally {
                isSaving = false;
                if (needsFollowUpSave) {
                    needsFollowUpSave = false;
                    if (textarea.value.trim() !== savedValue) {
                        persistValue();
                    }
                }
            }
        }

        function flushKeepalive() {
            clearTimeout(debounceTimer);
            const value = textarea.value.trim();
            if (value === savedValue) return;

            savedValue = value;
            updateDisplay(value);
            fetch(`/api/books/${bookId}`, {
                method: 'PATCH',
                keepalive: true,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ [fieldName]: value }),
            }).catch(() => {});
        }

        function setEditing(isOpen) {
            displayEl.classList.toggle('hidden', isOpen);
            inlineForm.classList.toggle('hidden', !isOpen);
            toggleBtn.classList.toggle('hidden', isOpen);
            if (isOpen) {
                autoResize();
                textarea.focus();
                textarea.setSelectionRange(textarea.value.length, textarea.value.length);
            }
        }

        toggleBtn.addEventListener('click', () => setEditing(true));

        displayEl.addEventListener('click', () => {
            const selectedText = window.getSelection?.()?.toString() || '';
            if (selectedText.length > 0) return;
            setEditing(true);
        });

        textarea.addEventListener('input', () => {
            autoResize();
            clearTimeout(debounceTimer);

            const current = textarea.value.trim();
            if (current === savedValue) {
                setStatus('idle', '');
                return;
            }

            setStatus('pending', 'Canvis pendents...');
            debounceTimer = setTimeout(() => {
                persistValue();
            }, 900);
        });

        textarea.addEventListener('keydown', async (event) => {
            if (event.key === 'Escape' || ((event.ctrlKey || event.metaKey) && event.key === 'Enter')) {
                event.preventDefault();
                clearTimeout(debounceTimer);
                await persistValue();
                setEditing(false);
            }
        });

        inlineForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearTimeout(debounceTimer);
            const ok = await persistValue();
            if (ok) {
                setEditing(false);
            }
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                flushKeepalive();
            }
        });
        window.addEventListener('pagehide', flushKeepalive);
    }

    setupInlineSection({
        fieldName: 'review',
        toggleBtnId: 'toggle-review-edit-btn',
        displayId: 'review-display',
        formId: 'review-inline-form',
        textareaId: 'review-inline-textarea',
        statusId: 'review-save-status',
        emptyHtml: '<p class="text-sm text-ink-400 italic">Encara no has escrit cap ressenya per a aquest llibre. Clica aquí o a «Editar» per anotar les teves impressions.</p>',
        textClass: 'text-[15px] leading-7 text-ink-700',
    });

    setupInlineSection({
        fieldName: 'notes',
        toggleBtnId: 'toggle-notes-edit-btn',
        displayId: 'notes-display',
        formId: 'notes-inline-form',
        textareaId: 'notes-inline-textarea',
        statusId: 'notes-save-status',
        emptyHtml: '<p class="text-sm text-ink-400 italic leading-8">Espai obert per a apunts ràpids, emocions, context de lectura o reflexions lliures. Clica aquí per començar a escriure.</p>',
        textClass: 'text-[15px] leading-8 text-ink-700',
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
        el.className = 'quote-card bg-paper-100/90 border border-paper-300/80 rounded-2xl pl-8 sm:pl-10 pr-3.5 sm:pr-4 py-3.5 sm:py-4 break-words';

        const pageHtml = quote.page !== null && quote.page !== undefined
            ? `<span class="px-2 py-0.5 rounded-md bg-paper-200 text-ink-700 font-medium">pàg. ${escapeHtml(quote.page)}</span>`
            : '<span>Fragment guardat</span>';
        const pageInputVal = quote.page !== null && quote.page !== undefined ? escapeHtml(quote.page) : '';

        el.innerHTML = `
            <div data-detail-quote-view>
                <p data-detail-quote-text class="font-serif italic text-base sm:text-[17px] leading-relaxed text-ink-900 whitespace-pre-line">${escapeHtml(quote.text)}</p>
                <div class="mt-2.5 flex items-center justify-between gap-2 text-xs text-ink-400">
                    <span data-detail-quote-page-wrap>${pageHtml}</span>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <button type="button" data-edit-detail-quote="${escapeHtml(quote.id)}" class="text-ink-500 hover:text-forest-700 transition-colors font-medium">
                            Editar
                        </button>
                        <button type="button" data-delete-quote="${escapeHtml(quote.id)}" class="text-ink-400 hover:text-terracotta-600 transition-colors font-medium">
                            Eliminar
                        </button>
                    </div>
                </div>
            </div>
            <form data-detail-quote-form class="hidden space-y-2.5">
                <textarea data-detail-quote-input rows="3" required class="w-full px-3 py-2 text-base sm:text-sm bg-paper-50 border border-paper-300 rounded-xl text-ink-900 font-serif italic focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">${escapeHtml(quote.text)}</textarea>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <label class="text-xs text-ink-500">Pàg.:</label>
                        <input type="number" data-detail-quote-page-input min="1" max="50000" value="${pageInputVal}" placeholder="Opcional" class="w-20 px-2.5 py-1 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-lg text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" data-cancel-detail-quote class="px-3 py-1 rounded-lg border border-paper-300 text-xs font-medium text-ink-600 hover:bg-paper-200 transition-colors">
                            Cancel·lar
                        </button>
                        <button type="submit" class="px-3.5 py-1 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                            Guardar
                        </button>
                    </div>
                </div>
            </form>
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
        const editBtn = event.target.closest('[data-edit-detail-quote]');
        if (editBtn) {
            const card = editBtn.closest('[data-quote-id]');
            card?.querySelector('[data-detail-quote-view]')?.classList.add('hidden');
            const formEl = card?.querySelector('[data-detail-quote-form]');
            formEl?.classList.remove('hidden');
            formEl?.querySelector('[data-detail-quote-input]')?.focus();
            return;
        }

        const cancelBtn = event.target.closest('[data-cancel-detail-quote]');
        if (cancelBtn) {
            const card = cancelBtn.closest('[data-quote-id]');
            const textEl = card?.querySelector('[data-detail-quote-text]');
            const inputEl = card?.querySelector('[data-detail-quote-input]');
            if (textEl && inputEl) inputEl.value = textEl.textContent || '';
            card?.querySelector('[data-detail-quote-form]')?.classList.add('hidden');
            card?.querySelector('[data-detail-quote-view]')?.classList.remove('hidden');
            return;
        }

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

    quotesList?.addEventListener('submit', async (event) => {
        const formEl = event.target.closest('[data-detail-quote-form]');
        if (!formEl) return;
        event.preventDefault();

        const card = formEl.closest('[data-quote-id]');
        const quoteId = card?.dataset.quoteId;
        if (!card || !quoteId) return;

        const inputEl = formEl.querySelector('[data-detail-quote-input]');
        const pageInput = formEl.querySelector('[data-detail-quote-page-input]');
        const submitBtn = formEl.querySelector('button[type="submit"]');
        const nextText = inputEl?.value.trim() || '';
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
            const textEl = card.querySelector('[data-detail-quote-text]');
            const pageWrap = card.querySelector('[data-detail-quote-page-wrap]');
            if (textEl) textEl.textContent = saved.text;
            if (pageWrap) {
                pageWrap.innerHTML = saved.page !== null && saved.page !== undefined
                    ? `<span class="px-2 py-0.5 rounded-md bg-paper-200 text-ink-700 font-medium">pàg. ${escapeHtml(saved.page)}</span>`
                    : '<span>Fragment guardat</span>';
            }
            formEl.classList.add('hidden');
            card.querySelector('[data-detail-quote-view]')?.classList.remove('hidden');
            showToast('Cita actualitzada.');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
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

    // --- Progrés de lectura (pàgina actual amb autoguardat i botons +10 / +25) ---
    if (progressSection && quickCurrentPageInput) {
        const pageCount = progressSection.dataset.pageCount !== ''
            ? Number(progressSection.dataset.pageCount)
            : null;
        let lastSavedPage = quickCurrentPageInput.value.trim() !== ''
            ? Number(quickCurrentPageInput.value.trim())
            : null;
        let progressDebounceTimer = null;

        function renderProgressUI(curPage) {
            const hasPage = curPage !== null && !Number.isNaN(curPage) && curPage > 0;
            if (pageCount !== null && pageCount > 0) {
                const pct = hasPage ? Math.min(100, Math.round((curPage / pageCount) * 100)) : 0;
                if (detailProgressBar) detailProgressBar.style.width = `${pct}%`;
                if (detailProgressPercent) detailProgressPercent.textContent = `${pct}%`;
            } else if (detailProgressPercent) {
                detailProgressPercent.textContent = hasPage ? `pàg. ${curPage}` : '0%';
            }
        }

        async function saveCurrentPage(rawValue) {
            clearTimeout(progressDebounceTimer);
            const trimmed = String(rawValue ?? '').trim();
            const parsed = trimmed === '' ? null : Number(trimmed);

            if (parsed !== null && (!Number.isInteger(parsed) || parsed < 0 || parsed > 50000)) {
                showToast('Introdueix un número de pàgina vàlid.', 'error');
                quickCurrentPageInput.value = lastSavedPage !== null ? String(lastSavedPage) : '';
                renderProgressUI(lastSavedPage);
                return;
            }

            const normalized = parsed === 0 ? null : parsed;
            if (normalized !== null && pageCount !== null && normalized > pageCount) {
                showToast(`La pàgina actual no pot superar les ${pageCount} pàgines del llibre.`, 'error');
                quickCurrentPageInput.value = lastSavedPage !== null ? String(lastSavedPage) : '';
                renderProgressUI(lastSavedPage);
                return;
            }

            if (normalized === lastSavedPage) return;

            if (progressSaveStatus) progressSaveStatus.textContent = 'Guardant…';
            try {
                await apiRequest(`/api/books/${bookId}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ current_page: normalized }),
                });
                lastSavedPage = normalized;
                quickCurrentPageInput.value = normalized !== null ? String(normalized) : '';
                renderProgressUI(normalized);
                if (progressSaveStatus) {
                    progressSaveStatus.textContent = 'Guardat';
                    setTimeout(() => {
                        if (progressSaveStatus.textContent === 'Guardat') {
                            progressSaveStatus.textContent = '';
                        }
                    }, 1800);
                }
            } catch (err) {
                quickCurrentPageInput.value = lastSavedPage !== null ? String(lastSavedPage) : '';
                renderProgressUI(lastSavedPage);
                if (progressSaveStatus) progressSaveStatus.textContent = '';
                showToast(err.message, 'error');
            }
        }

        quickCurrentPageInput.addEventListener('input', () => {
            const val = quickCurrentPageInput.value.trim();
            const num = val === '' ? null : Number(val);
            if (num === null || (!Number.isNaN(num) && num >= 0 && (pageCount === null || num <= pageCount))) {
                renderProgressUI(num);
            }
            clearTimeout(progressDebounceTimer);
            progressDebounceTimer = setTimeout(() => saveCurrentPage(quickCurrentPageInput.value), 650);
        });

        quickCurrentPageInput.addEventListener('blur', () => {
            saveCurrentPage(quickCurrentPageInput.value);
        });

        quickCurrentPageInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                saveCurrentPage(quickCurrentPageInput.value);
                quickCurrentPageInput.blur();
            }
        });

        document.querySelectorAll('[data-progress-bump]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const delta = Number(btn.dataset.progressBump || 0);
                const current = Number(quickCurrentPageInput.value.trim() || 0);
                let next = Math.max(0, (Number.isNaN(current) ? 0 : current) + delta);
                if (pageCount !== null && pageCount > 0) {
                    next = Math.min(pageCount, next);
                }
                quickCurrentPageInput.value = String(next);
                renderProgressUI(next);
                saveCurrentPage(next);
            });
        });
    }

    // --- Biblioteca de casa (en propietat, ubicació, préstec fet i préstec rebut) ---
    const ownedToggleBtn = document.getElementById('detail-owned-toggle');
    const detailInvForm = document.getElementById('detail-inventory-form');
    const detailBorrowedForm = document.getElementById('detail-borrowed-form');
    const detailLocInput = document.getElementById('detail-shelf-location');
    const detailLentInput = document.getElementById('detail-lent-to');
    const detailInvSaveBtn = document.getElementById('detail-inventory-save-btn');
    const detailBorrowedInput = document.getElementById('detail-borrowed-from');
    const detailBorrowedSaveBtn = document.getElementById('detail-borrowed-save-btn');
    const detailBorrowedClearBtn = document.getElementById('detail-borrowed-clear-btn');
    const detailBorrowedLink = document.getElementById('detail-borrowed-link');

    ownedToggleBtn?.addEventListener('click', async () => {
        const currentlyOwned = ownedToggleBtn.dataset.owned === '1';
        const nextOwned = !currentlyOwned;
        ownedToggleBtn.disabled = true;

        try {
            const payload = nextOwned
                ? { is_owned: true, borrowed_from: null }
                : { is_owned: false, lent_to: null };
            await apiRequest(`/api/books/${bookId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });

            ownedToggleBtn.dataset.owned = nextOwned ? '1' : '0';
            ownedToggleBtn.textContent = nextOwned ? 'A casa ✓' : '+ Tinc a casa';
            ownedToggleBtn.className = nextOwned
                ? 'px-3 py-1 rounded-full text-xs font-semibold border transition-colors shrink-0 bg-forest-600 text-paper-50 border-forest-600'
                : 'px-3 py-1 rounded-full text-xs font-semibold border transition-colors shrink-0 bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200';
            detailInvForm?.classList.toggle('hidden', !nextOwned);
            detailBorrowedForm?.classList.toggle('hidden', nextOwned);
            if (!nextOwned && detailLentInput) detailLentInput.value = '';
            if (nextOwned && detailBorrowedInput) detailBorrowedInput.value = '';
            showToast(nextOwned ? 'Afegit a la biblioteca de casa!' : 'Tret de la biblioteca de casa.');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            ownedToggleBtn.disabled = false;
        }
    });

    detailInvForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (detailInvSaveBtn) detailInvSaveBtn.disabled = true;
        try {
            const loc = detailLocInput?.value.trim() || '';
            const lent = detailLentInput?.value.trim() || '';
            await apiRequest(`/api/books/${bookId}`, {
                method: 'PATCH',
                body: JSON.stringify({
                    is_owned: true,
                    shelf_location: loc !== '' ? loc : null,
                    lent_to: lent !== '' ? lent : null,
                }),
            });
            showToast('Ubicació i préstec guardats.');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            if (detailInvSaveBtn) detailInvSaveBtn.disabled = false;
        }
    });

    async function saveBorrowedFrom(nextValue) {
        if (detailBorrowedSaveBtn) detailBorrowedSaveBtn.disabled = true;
        try {
            const val = String(nextValue || '').trim();
            await apiRequest(`/api/books/${bookId}`, {
                method: 'PATCH',
                body: JSON.stringify({
                    is_owned: false,
                    borrowed_from: val !== '' ? val : null,
                }),
            });
            if (detailBorrowedInput) detailBorrowedInput.value = val;
            detailBorrowedClearBtn?.classList.toggle('hidden', val === '');
            detailBorrowedLink?.classList.toggle('hidden', val !== '');
            showToast(val !== '' ? `Préstec de «${val}» guardat.` : 'Préstec marcat com a retornat!');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            if (detailBorrowedSaveBtn) detailBorrowedSaveBtn.disabled = false;
        }
    }

    detailBorrowedForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        saveBorrowedFrom(detailBorrowedInput?.value || '');
    });

    detailBorrowedClearBtn?.addEventListener('click', () => {
        saveBorrowedFrom('');
    });

    // --- Rerelectures i historial de lectures ---
    const startRereadBtn = document.getElementById('start-reread-btn');
    const toggleAddSessionBtn = document.getElementById('toggle-add-session-btn');
    const addSessionForm = document.getElementById('add-session-form');
    const cancelAddSessionBtn = document.getElementById('cancel-add-session-btn');
    const saveSessionBtn = document.getElementById('save-session-btn');
    const sessionsList = document.getElementById('reading-sessions-list');

    startRereadBtn?.addEventListener('click', async () => {
        const confirmed = window.confirm(
            'Iniciar una rerelectura? La lectura actual s’arxivarà a l’historial i el llibre passarà a «Llegint» amb data d’inici d’avui.'
        );
        if (!confirmed) return;

        startRereadBtn.disabled = true;
        try {
            const res = await apiRequest(`/api/books/${bookId}/reread`, { method: 'POST' });
            showToast(res.message || 'Bona rerelectura!');
            setTimeout(() => window.location.reload(), 500);
        } catch (err) {
            showToast(err.message, 'error');
            startRereadBtn.disabled = false;
        }
    });

    toggleAddSessionBtn?.addEventListener('click', () => {
        addSessionForm?.classList.toggle('hidden');
    });

    cancelAddSessionBtn?.addEventListener('click', () => {
        addSessionForm?.classList.add('hidden');
    });

    addSessionForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (saveSessionBtn) saveSessionBtn.disabled = true;

        try {
            const payload = {
                start_date: document.getElementById('session-start-date')?.value || null,
                end_date: document.getElementById('session-end-date')?.value || null,
                rating: document.getElementById('session-rating')?.value || null,
                notes: document.getElementById('session-notes')?.value.trim() || '',
            };
            const res = await apiRequest(`/api/books/${bookId}/sessions`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            showToast(res.message || 'Lectura afegida a l’historial.');
            setTimeout(() => window.location.reload(), 450);
        } catch (err) {
            showToast(err.message, 'error');
            if (saveSessionBtn) saveSessionBtn.disabled = false;
        }
    });

    sessionsList?.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-delete-session]');
        if (!btn) return;
        const sessId = btn.dataset.deleteSession;
        if (!sessId) return;
        if (!window.confirm('Eliminar aquesta lectura de l’historial?')) return;

        btn.disabled = true;
        try {
            await apiRequest(`/api/sessions/${encodeURIComponent(sessId)}`, { method: 'DELETE' });
            showToast('Lectura eliminada de l’historial.');
            setTimeout(() => window.location.reload(), 400);
        } catch (err) {
            showToast(err.message, 'error');
            btn.disabled = false;
        }
    });
});
