/**
 * Interactivitat de la Biblioteca de casa (`/casa`):
 * - Selector ràpid per marcar llibres existents com a "A casa".
 * - Filtres per estat (tots, pendents, llegits, llegint, prestats), ubicació, format i cerca.
 * - Edició ràpida d'ubicació/prestatge, gestió de préstecs ("Tornat") i treure de casa.
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const { apiRequest, showToast } = window.NeusiiApp;

    function normalizeText(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    // 1. Selector ràpid amb selecció múltiple ("Seleccionar tots" + "Afegir seleccionats")
    const picker = document.getElementById('existing-books-picker');
    const togglePickerBtn = document.getElementById('toggle-existing-picker-btn');
    const emptyOpenPickerBtn = document.getElementById('empty-open-picker-btn');
    const closePickerBtn = document.getElementById('close-existing-picker-btn');
    const pickerSearch = document.getElementById('existing-picker-search');
    const pickerList = document.getElementById('existing-picker-list');
    const selectAllBtn = document.getElementById('picker-select-all-btn');
    const clearAllBtn = document.getElementById('picker-clear-all-btn');
    const bulkLocationInput = document.getElementById('bulk-owned-location');
    const bulkSubmitBtn = document.getElementById('bulk-owned-submit-btn');

    function getCheckedPickerIds() {
        if (!pickerList) return [];
        return Array.from(pickerList.querySelectorAll('[data-picker-checkbox]:checked'))
            .map((cb) => Number(cb.value))
            .filter((n) => Number.isInteger(n) && n > 0);
    }

    function updateBulkButtonUI() {
        if (!bulkSubmitBtn) return;
        const count = getCheckedPickerIds().length;
        bulkSubmitBtn.disabled = count === 0;
        bulkSubmitBtn.textContent = count === 1
            ? 'Afegir 1 llibre seleccionat'
            : `Afegir seleccionats (${count})`;
    }

    function openPicker() {
        picker?.classList.remove('hidden');
        pickerSearch?.focus();
    }

    togglePickerBtn?.addEventListener('click', () => {
        if (picker?.classList.contains('hidden')) {
            openPicker();
        } else {
            picker?.classList.add('hidden');
        }
    });
    emptyOpenPickerBtn?.addEventListener('click', openPicker);
    closePickerBtn?.addEventListener('click', () => picker?.classList.add('hidden'));

    pickerSearch?.addEventListener('input', () => {
        const q = normalizeText(pickerSearch.value.trim());
        pickerList?.querySelectorAll('[data-picker-row]').forEach((row) => {
            const hay = normalizeText(row.dataset.search || '');
            row.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });
    });

    pickerList?.addEventListener('change', (event) => {
        if (event.target.matches('[data-picker-checkbox]')) {
            updateBulkButtonUI();
        }
    });

    selectAllBtn?.addEventListener('click', () => {
        pickerList?.querySelectorAll('[data-picker-row]:not(.hidden) [data-picker-checkbox]').forEach((cb) => {
            cb.checked = true;
        });
        updateBulkButtonUI();
    });

    clearAllBtn?.addEventListener('click', () => {
        pickerList?.querySelectorAll('[data-picker-checkbox]').forEach((cb) => {
            cb.checked = false;
        });
        updateBulkButtonUI();
    });

    bulkSubmitBtn?.addEventListener('click', async () => {
        const ids = getCheckedPickerIds();
        if (ids.length === 0) return;

        bulkSubmitBtn.disabled = true;
        bulkSubmitBtn.textContent = 'Afegint...';
        try {
            const loc = bulkLocationInput?.value.trim() || '';
            const res = await apiRequest('/api/books/bulk-owned', {
                method: 'POST',
                body: JSON.stringify({
                    ids,
                    shelf_location: loc !== '' ? loc : null,
                }),
            });
            showToast(res.message || 'Llibres afegits a la biblioteca de casa!');
            setTimeout(() => window.location.reload(), 450);
        } catch (err) {
            showToast(err.message, 'error');
            updateBulkButtonUI();
        }
    });

    // 2. Filtres i ordenació de l'inventari
    const listEl = document.getElementById('inv-books-list');
    if (!listEl) return;

    const tabs = Array.from(document.querySelectorAll('[data-inv-tab]'));
    const searchInput = document.getElementById('inv-search');
    const locationSelect = document.getElementById('inv-location');
    const formatSelect = document.getElementById('inv-format');
    const sortSelect = document.getElementById('inv-sort');
    const emptyFiltered = document.getElementById('inv-empty-filtered');
    const resetBtn = document.getElementById('inv-reset-btn');
    const hasAnyOwned = Boolean(listEl.querySelector('[data-inv-card][data-owned="1"]'));
    let activeTab = hasAnyOwned ? 'ALL' : 'BORROWED';

    function updateTabUI() {
        tabs.forEach((tab) => {
            const active = tab.dataset.invTab === activeTab;
            tab.classList.toggle('bg-forest-600', active);
            tab.classList.toggle('text-paper-50', active);
            tab.classList.toggle('border-forest-600', active);
            tab.classList.toggle('bg-paper-100', !active);
            tab.classList.toggle('text-ink-700', !active);
            tab.classList.toggle('border-paper-300', !active);
        });
    }

    function applyFilters() {
        const cards = Array.from(listEl.querySelectorAll('[data-inv-card]'));
        const q = normalizeText(searchInput?.value.trim() || '');
        const loc = (locationSelect?.value || '').toLowerCase();
        const fmt = formatSelect?.value || '';
        const sortBy = sortSelect?.value || 'title';
        const visible = [];

        cards.forEach((card) => {
            const isOwned = card.dataset.owned === '1';
            const isBorrowed = card.dataset.borrowed === '1';
            const st = card.dataset.status || '';
            const cLoc = (card.dataset.location || '').toLowerCase();
            const cLent = (card.dataset.lentTo || '').toLowerCase();
            const cFmt = card.dataset.format || '';
            const hay = normalizeText(
                `${card.dataset.title || ''} ${card.dataset.author || ''} ${card.dataset.series || ''} ${cLoc} ${cLent}`
            );

            let ok = true;
            if (activeTab === 'BORROWED') {
                if (!isBorrowed) ok = false;
            } else {
                if (!isOwned) ok = false;
                if (activeTab === 'READ' && st !== 'LLEGIT') ok = false;
                if (activeTab === 'UNREAD' && st === 'LLEGIT') ok = false;
                if (activeTab === 'READING' && st !== 'LLEGINT') ok = false;
                if (activeTab === 'LENT' && cLent === '') ok = false;
            }

            if (ok && q !== '' && !hay.includes(q)) ok = false;
            if (ok && fmt !== '' && cFmt !== fmt) ok = false;
            if (ok && activeTab !== 'BORROWED' && loc !== '') {
                if (loc === '__none__') {
                    if (cLoc !== '') ok = false;
                } else if (cLoc !== loc) {
                    ok = false;
                }
            }

            card.classList.toggle('hidden', !ok);
            if (ok) visible.push(card);
        });

        visible.sort((a, b) => {
            if (sortBy === 'author') {
                return (a.dataset.author || '').localeCompare(b.dataset.author || '', 'ca');
            }
            if (sortBy === 'location') {
                const lA = a.dataset.location || 'zzzz';
                const lB = b.dataset.location || 'zzzz';
                const cmp = lA.localeCompare(lB, 'ca');
                return cmp !== 0 ? cmp : (a.dataset.title || '').localeCompare(b.dataset.title || '', 'ca');
            }
            if (sortBy === 'series') {
                const sA = a.dataset.series || '';
                const sB = b.dataset.series || '';
                if (sA !== '' && sB === '') return -1;
                if (sA === '' && sB !== '') return 1;
                const sCmp = sA.localeCompare(sB, 'ca');
                if (sCmp !== 0) return sCmp;
                const nA = a.dataset.seriesNumber !== '' ? Number(a.dataset.seriesNumber) : 999999;
                const nB = b.dataset.seriesNumber !== '' ? Number(b.dataset.seriesNumber) : 999999;
                if (nA !== nB) return nA - nB;
                return (a.dataset.title || '').localeCompare(b.dataset.title || '', 'ca');
            }
            if (sortBy === 'recent') {
                return (b.dataset.updatedAt || '').localeCompare(a.dataset.updatedAt || '');
            }
            return (a.dataset.title || '').localeCompare(b.dataset.title || '', 'ca');
        });

        visible.forEach((card) => listEl.appendChild(card));
        emptyFiltered?.classList.toggle('hidden', visible.length > 0 || cards.length === 0);
        listEl.classList.toggle('hidden', visible.length === 0);
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            activeTab = tab.dataset.invTab || 'ALL';
            updateTabUI();
            applyFilters();
        });
    });

    updateTabUI();
    applyFilters();

    searchInput?.addEventListener('input', applyFilters);
    locationSelect?.addEventListener('change', applyFilters);
    formatSelect?.addEventListener('change', applyFilters);
    sortSelect?.addEventListener('change', applyFilters);
    resetBtn?.addEventListener('click', () => {
        activeTab = 'ALL';
        if (searchInput) searchInput.value = '';
        if (locationSelect) locationSelect.value = '';
        if (formatSelect) formatSelect.value = '';
        updateTabUI();
        applyFilters();
    });

    // 3. Accions en cada targeta: editar ubicació/préstec, marcar tornat, treure de casa
    listEl.addEventListener('click', async (event) => {
        const card = event.target.closest('[data-inv-card]');
        if (!card) return;

        if (event.target.closest('[data-inv-toggle-edit]')) {
            const form = card.querySelector('[data-inv-edit-form]');
            form?.classList.toggle('hidden');
            form?.querySelector('[data-inv-loc-input]')?.focus();
            return;
        }

        if (event.target.closest('[data-inv-cancel-edit]')) {
            card.querySelector('[data-inv-edit-form]')?.classList.add('hidden');
            return;
        }

        const returnBtn = event.target.closest('[data-inv-return]');
        if (returnBtn) {
            const id = returnBtn.dataset.invReturn;
            if (!id) return;
            returnBtn.disabled = true;
            try {
                await apiRequest(`/api/books/${encodeURIComponent(id)}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ lent_to: null }),
                });
                showToast('Llibre marcat com a retornat a casa!');
                setTimeout(() => window.location.reload(), 450);
            } catch (err) {
                showToast(err.message, 'error');
                returnBtn.disabled = false;
            }
            return;
        }

        const returnBorrowedBtn = event.target.closest('[data-inv-return-borrowed]');
        if (returnBorrowedBtn) {
            const id = returnBorrowedBtn.dataset.invReturnBorrowed;
            if (!id) return;
            returnBorrowedBtn.disabled = true;
            try {
                await apiRequest(`/api/books/${encodeURIComponent(id)}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ borrowed_from: null }),
                });
                showToast('Préstec marcat com a retornat!');
                setTimeout(() => window.location.reload(), 450);
            } catch (err) {
                showToast(err.message, 'error');
                returnBorrowedBtn.disabled = false;
            }
            return;
        }

        const removeBtn = event.target.closest('[data-inv-remove-owned]');
        if (removeBtn) {
            const id = removeBtn.dataset.invRemoveOwned;
            if (!id) return;
            if (!window.confirm('Treure aquest llibre de la biblioteca de casa? Continuarà guardat al teu diari de lectura.')) {
                return;
            }
            removeBtn.disabled = true;
            try {
                await apiRequest(`/api/books/${encodeURIComponent(id)}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ is_owned: false, lent_to: null }),
                });
                showToast('Tret de la biblioteca de casa.');
                setTimeout(() => window.location.reload(), 450);
            } catch (err) {
                showToast(err.message, 'error');
                removeBtn.disabled = false;
            }
        }
    });

    listEl.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-inv-edit-form]');
        if (!form) return;
        event.preventDefault();

        const card = form.closest('[data-inv-card]');
        const id = card?.dataset.id;
        if (!card || !id) return;

        const locVal = form.querySelector('[data-inv-loc-input]')?.value.trim() || '';
        const lentVal = form.querySelector('[data-inv-lent-input]')?.value.trim() || '';
        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;

        try {
            await apiRequest(`/api/books/${encodeURIComponent(id)}`, {
                method: 'PATCH',
                body: JSON.stringify({
                    shelf_location: locVal !== '' ? locVal : null,
                    lent_to: lentVal !== '' ? lentVal : null,
                }),
            });
            showToast('Ubicació i préstec guardats.');
            setTimeout(() => window.location.reload(), 450);
        } catch (err) {
            showToast(err.message, 'error');
            if (btn) btn.disabled = false;
        }
    });
});
