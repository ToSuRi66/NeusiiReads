/**
 * Lògica del formulari d'afegir/editar llibres (`/llibres/nou` i `/llibres/{id}/editar`):
 * - Cerca a Open Library via `fetch()`.
 * - Pujada de portada pròpia a `POST /api/uploads`.
 * - Enviament JSON cap a `POST /api/books` o `PUT /api/books/{id}`.
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const { escapeHtml, formatRating, getLocalIsoDate, showToast, apiRequest, createStarPicker } = window.NeusiiApp;

    const form = document.getElementById('book-form');
    if (!form) return;

    const mode = form.dataset.mode || 'create';
    const bookId = form.dataset.bookId || '';

    const olInput = document.getElementById('ol-search-input');
    const olBtn = document.getElementById('ol-search-btn');
    const olStatus = document.getElementById('ol-search-status');
    const olResults = document.getElementById('ol-results');
    const sourceButtons = Array.from(document.querySelectorAll('[data-search-source]'));
    let activeSearchSource = 'all';

    sourceButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeSearchSource = btn.dataset.searchSource || 'all';
            sourceButtons.forEach((other) => {
                const isSelected = other.dataset.searchSource === activeSearchSource;
                other.classList.toggle('bg-forest-600', isSelected);
                other.classList.toggle('text-paper-50', isSelected);
                other.classList.toggle('border-forest-600', isSelected);
                other.classList.toggle('bg-paper-50', !isSelected);
                other.classList.toggle('text-ink-700', !isSelected);
                other.classList.toggle('border-paper-300', !isSelected);
                other.classList.toggle('hover:bg-paper-200', !isSelected);
            });
            if (olInput && olInput.value.trim().length >= 2) {
                searchBookCatalog();
            }
        });
    });

    const coverFileInput = document.getElementById('cover-file-input');
    const coverUploadLabel = document.getElementById('cover-upload-label');
    const coverUrlInput = document.getElementById('cover_url');
    const coverPreviewImg = document.getElementById('cover-preview-img');
    const coverPlaceholder = document.getElementById('cover-preview-placeholder');
    const coverClearBtn = document.getElementById('cover-clear-btn');

    const statusInput = document.getElementById('status');
    const statusOptionBtns = Array.from(document.querySelectorAll('[data-status-option]'));
    const ratingInput = document.getElementById('rating');
    const pageCountInput = document.getElementById('page_count');
    const chapterCountInput = document.getElementById('chapter_count');
    const currentPageInput = document.getElementById('current_page');
    const formProgressWrap = document.getElementById('form-progress-wrap');
    const formProgressPreview = document.getElementById('form-progress-preview');

    function updateFormProgressPreview() {
        if (!formProgressPreview || !currentPageInput) return;
        const cur = Number(currentPageInput.value);
        const total = Number(pageCountInput?.value || 0);
        if (currentPageInput.value.trim() === '' || Number.isNaN(cur) || cur <= 0) {
            formProgressPreview.textContent = '';
            return;
        }
        if (total > 0) {
            const pct = Math.min(100, Math.round((cur / total) * 100));
            formProgressPreview.textContent = cur > total ? `Supera ${total} pàg.` : `${pct}% (${cur} / ${total} pàg.)`;
        } else {
            formProgressPreview.textContent = `Pàg. ${cur}`;
        }
    }

    currentPageInput?.addEventListener('input', updateFormProgressPreview);
    pageCountInput?.addEventListener('input', updateFormProgressPreview);
    updateFormProgressPreview();

    const isOwnedCheckbox = document.getElementById('is_owned');
    const ownedDetailsWrap = document.getElementById('form-owned-details');
    const borrowedWrap = document.getElementById('form-borrowed-wrap');
    isOwnedCheckbox?.addEventListener('change', () => {
        ownedDetailsWrap?.classList.toggle('hidden', !isOwnedCheckbox.checked);
        borrowedWrap?.classList.toggle('hidden', isOwnedCheckbox.checked);
    });

    // --- Detecció automàtica de possibles duplicats per ISBN o títol/autor ---
    const titleInput = document.getElementById('title');
    const authorInput = document.getElementById('author');
    const isbnInput = document.getElementById('isbn');
    const dupBanner = document.getElementById('duplicate-warning-banner');
    const dupList = document.getElementById('duplicate-warning-list');
    let dupTimer = null;
    let lastDupKey = '';

    async function checkDuplicatesNow() {
        if (!dupBanner || !dupList) return;
        const titleVal = titleInput?.value.trim() || '';
        const authorVal = authorInput?.value.trim() || '';
        const isbnVal = isbnInput?.value.trim() || '';
        const cleanIsbn = isbnVal.replace(/[^0-9Xx]/g, '');

        if (cleanIsbn.length < 10 && titleVal.length < 3) {
            dupBanner.classList.add('hidden');
            dupList.innerHTML = '';
            lastDupKey = '';
            return;
        }

        const key = `${cleanIsbn}|${titleVal.toLowerCase()}|${authorVal.toLowerCase()}`;
        if (key === lastDupKey) return;
        lastDupKey = key;

        try {
            const params = new URLSearchParams();
            if (isbnVal) params.set('isbn', isbnVal);
            if (titleVal) params.set('title', titleVal);
            if (authorVal) params.set('author', authorVal);
            if (mode === 'edit' && bookId) params.set('exclude_id', bookId);

            const data = await apiRequest(`/api/books/duplicates?${params.toString()}`);
            const dups = Array.isArray(data.duplicates) ? data.duplicates : [];

            if (dups.length === 0) {
                dupBanner.classList.add('hidden');
                dupList.innerHTML = '';
                return;
            }

            dupList.innerHTML = dups.map((d) => {
                const ownedHint = d.is_owned
                    ? (d.shelf_location ? ` · A casa (${escapeHtml(d.shelf_location)})` : ' · A casa')
                    : '';
                const trashHint = d.is_trashed ? ' · A la paperera' : '';
                const linkHref = d.is_trashed ? '/copies' : `/llibres/${encodeURIComponent(d.id)}`;
                const linkLabel = d.is_trashed ? 'Veure a Paperera' : 'Obrir fitxa →';
                return `
                    <li class="flex flex-wrap items-center justify-between gap-2 bg-paper-50/80 border border-amber-200 rounded-xl px-3 py-2 text-xs">
                        <div class="min-w-0">
                            <span class="font-semibold text-ink-900">${escapeHtml(d.title)}</span>
                            <span class="text-ink-500"> · ${escapeHtml(d.author)}</span>
                            <span class="block text-[11px] text-amber-900/80">
                                ${escapeHtml(d.match_reason)} · ${escapeHtml(d.status_label)}${ownedHint}${trashHint}
                            </span>
                        </div>
                        <a href="${linkHref}" class="font-semibold text-forest-700 hover:underline shrink-0">${linkLabel}</a>
                    </li>
                `;
            }).join('');
            dupBanner.classList.remove('hidden');
        } catch (_) {
            // Mai interrompem el formulari si falla la comprovació auxiliar
        }
    }

    function scheduleDuplicateCheck() {
        clearTimeout(dupTimer);
        dupTimer = setTimeout(checkDuplicatesNow, 380);
    }

    titleInput?.addEventListener('input', scheduleDuplicateCheck);
    authorInput?.addEventListener('input', scheduleDuplicateCheck);
    isbnInput?.addEventListener('input', scheduleDuplicateCheck);

    function updateFormStatusUI(selectedStatus) {
        if (statusInput) statusInput.value = selectedStatus;
        if (formProgressWrap) {
            const hasCurPage = currentPageInput && currentPageInput.value.trim() !== '';
            formProgressWrap.classList.toggle('hidden', selectedStatus !== 'LLEGINT' && !hasCurPage);
        }
        statusOptionBtns.forEach((btn) => {
            const isSelected = btn.dataset.statusOption === selectedStatus;
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            const activeCls = btn.dataset.activeClass || '';
            const inactiveCls = btn.dataset.inactiveClass || '';
            const spanCls = btn.dataset.spanClass || '';
            btn.className = `inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border transition-all ${spanCls} ${isSelected ? activeCls : inactiveCls}`;

            const dot = btn.querySelector('[data-status-dot]');
            if (dot) {
                dot.className = `w-2 h-2 rounded-full shrink-0 ${isSelected ? 'bg-paper-50' : (btn.dataset.dotClass || '')}`;
            }
        });
    }

    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');

    function syncDateClearButton(fieldId) {
        const input = document.getElementById(fieldId);
        const clearBtn = document.querySelector(`[data-date-clear="${fieldId}"]`);
        if (input && clearBtn) {
            clearBtn.classList.toggle('hidden', input.value.trim() === '');
        }
    }

    document.querySelectorAll('[data-date-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.dateTarget;
            const offset = Number(btn.dataset.datePreset || 0);
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            input.value = getLocalIsoDate(offset);
            syncDateClearButton(targetId);
        });
    });

    document.querySelectorAll('[data-date-clear]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.dateClear;
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            input.value = '';
            syncDateClearButton(targetId);
        });
    });

    startDateInput?.addEventListener('change', () => syncDateClearButton('start_date'));
    endDateInput?.addEventListener('change', () => syncDateClearButton('end_date'));

    statusOptionBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const val = btn.dataset.statusOption;
            if (!val) return;
            updateFormStatusUI(val);

            const today = getLocalIsoDate(0);
            if (val === 'LLEGINT' && startDateInput && startDateInput.value === '') {
                startDateInput.value = today;
                syncDateClearButton('start_date');
            } else if (val === 'LLEGIT' && endDateInput && endDateInput.value === '') {
                if (!startDateInput || startDateInput.value === '' || startDateInput.value <= today) {
                    endDateInput.value = today;
                    syncDateClearButton('end_date');
                }
            }
        });
    });
    const starPickerEl = document.getElementById('star-picker');
    const ratingLabel = document.getElementById('rating-label');
    const ratingClearBtn = document.getElementById('rating-clear-btn');

    const genresInput = document.getElementById('genres');
    const detectedGenresEl = document.getElementById('book-detected-genres');
    const initialQuotesList = document.getElementById('initial-quotes-list');
    const addInitialQuoteBtn = document.getElementById('add-initial-quote-btn');
    const submitBtn = document.getElementById('submit-book-btn');

    const sessionUploadedCovers = new Set();
    let isSubmittingSuccess = false;

    function deleteOrphanUpload(coverUrl, keepalive = false) {
        if (!coverUrl || !coverUrl.startsWith('/uploads/')) return;
        const filename = coverUrl.slice('/uploads/'.length);
        if (!filename) return;

        fetch(`/api/uploads/${encodeURIComponent(filename)}`, {
            method: 'DELETE',
            keepalive,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        }).catch(() => {});
    }

    function cleanupUnusedSessionUploads(keepUrl = '', keepalive = false) {
        sessionUploadedCovers.forEach((url) => {
            if (url !== keepUrl) {
                deleteOrphanUpload(url, keepalive);
                sessionUploadedCovers.delete(url);
            }
        });
    }

    window.addEventListener('pagehide', () => {
        if (!isSubmittingSuccess) {
            cleanupUnusedSessionUploads('', true);
        }
    });

    function updateCoverPreview(url) {
        const clean = String(url || '').trim();
        if (clean !== '') {
            coverPreviewImg.src = clean;
            coverPreviewImg.classList.remove('hidden');
            coverPlaceholder.classList.add('hidden');
            coverClearBtn.classList.remove('hidden');
        } else {
            coverPreviewImg.src = '';
            coverPreviewImg.classList.add('hidden');
            coverPlaceholder.classList.remove('hidden');
            coverClearBtn.classList.add('hidden');
        }
    }

    coverPreviewImg?.addEventListener('error', () => {
        coverPreviewImg.classList.add('hidden');
        coverPlaceholder.classList.remove('hidden');
    });

    coverUrlInput?.addEventListener('input', () => {
        updateCoverPreview(coverUrlInput.value);
    });

    coverClearBtn?.addEventListener('click', () => {
        const previousUrl = coverUrlInput.value.trim();
        coverUrlInput.value = '';
        if (coverFileInput) coverFileInput.value = '';
        updateCoverPreview('');
        if (sessionUploadedCovers.has(previousUrl)) {
            deleteOrphanUpload(previousUrl);
            sessionUploadedCovers.delete(previousUrl);
        }
    });

    coverFileInput?.addEventListener('change', async () => {
        const file = coverFileInput.files?.[0];
        if (!file) return;

        const formData = new FormData();
        formData.append('cover', file);

        const originalText = coverUploadLabel.textContent;
        coverUploadLabel.textContent = 'Pujant...';

        try {
            const res = await apiRequest('/api/uploads', {
                method: 'POST',
                body: formData,
            });
            cleanupUnusedSessionUploads(res.url);
            sessionUploadedCovers.add(res.url);
            coverUrlInput.value = res.url;
            updateCoverPreview(res.url);
            showToast('Portada pujada correctament.');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            coverUploadLabel.textContent = originalText;
            coverFileInput.value = '';
        }
    });

    function updateRatingUI(val) {
        ratingInput.value = val !== null ? String(val) : '';
        ratingLabel.textContent = val !== null ? `${formatRating(val)} / 5 estrelles` : 'Sense puntuació';
        ratingClearBtn.classList.toggle('hidden', val === null);
    }

    const starPicker = createStarPicker(starPickerEl, {
        initialValue: starPickerEl.dataset.initialRating || null,
        sizeClass: 'w-7 h-7',
        onChange: updateRatingUI,
    });

    ratingClearBtn?.addEventListener('click', () => {
        starPicker.setValue(null);
        updateRatingUI(null);
    });

    function addGenreToInput(genreToAdd) {
        if (!genresInput || !genreToAdd) return;

        const current = genresInput.value
            .split(',')
            .map((g) => g.trim())
            .filter(Boolean);

        const alreadyExists = current.some((g) => g.toLowerCase() === genreToAdd.toLowerCase());
        if (!alreadyExists) {
            current.push(genreToAdd);
            genresInput.value = current.join(', ');
        }
    }

    function renderDetectedGenres(genres) {
        if (!detectedGenresEl) return;
        detectedGenresEl.innerHTML = '';

        if (!Array.isArray(genres) || genres.length === 0) {
            detectedGenresEl.classList.add('hidden');
            return;
        }

        const label = document.createElement('span');
        label.className = 'text-[11px] text-ink-400 mr-0.5';
        label.textContent = 'Suggerits pel llibre:';
        detectedGenresEl.appendChild(label);

        genres.forEach((genre) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.dataset.genreChip = genre;
            chip.className = 'text-xs px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-900 hover:bg-forest-100 hover:text-forest-700 font-medium transition-colors';
            chip.textContent = `+ ${genre}`;
            detectedGenresEl.appendChild(chip);
        });

        detectedGenresEl.classList.remove('hidden');
    }

    document.addEventListener('click', (event) => {
        const chip = event.target.closest('[data-genre-chip]');
        if (!chip) return;
        addGenreToInput(chip.dataset.genreChip);
    });

    function appendInitialQuoteRow() {
        if (!initialQuotesList) return;
        const row = document.createElement('div');
        row.className = 'initial-quote-row flex flex-col sm:flex-row gap-2 items-stretch sm:items-start bg-paper-100 p-3 rounded-xl border border-paper-300/80';
        row.innerHTML = `
            <textarea rows="2"
                      placeholder="Escriu una cita preferida..."
                      class="quote-text-field flex-1 px-3 py-2 text-sm bg-paper-50 border border-paper-300 rounded-lg font-serif italic text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600"></textarea>
            <div class="flex sm:flex-col gap-2 items-center sm:items-end shrink-0">
                <input type="number" min="1" max="50000" placeholder="Pàg."
                       class="quote-page-field w-20 px-2.5 py-2 text-xs bg-paper-50 border border-paper-300 rounded-lg text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30">
                <button type="button" class="remove-quote-row text-xs text-terracotta-600 hover:text-terracotta-700 font-medium px-2 py-1">
                    Treure
                </button>
            </div>
        `;
        row.querySelector('.remove-quote-row').addEventListener('click', () => row.remove());
        initialQuotesList.appendChild(row);
    }

    addInitialQuoteBtn?.addEventListener('click', appendInitialQuoteRow);

    async function searchBookCatalog() {
        const query = olInput.value.trim();
        if (query.length < 2) {
            showToast('Escriu almenys 2 caràcters per cercar un llibre.', 'info');
            return;
        }

        const sourceNames = {
            all: 'Apple Books i Open Library',
            apple: 'Apple Books',
            openlibrary: 'Open Library',
        };

        olBtn.disabled = true;
        olBtn.textContent = 'Cercant...';
        olStatus.classList.remove('hidden');
        olStatus.textContent = `Consultant ${sourceNames[activeSearchSource] || sourceNames.all}...`;
        olResults.classList.add('hidden');
        olResults.innerHTML = '';

        try {
            const url = `/api/books/search?q=${encodeURIComponent(query)}&source=${encodeURIComponent(activeSearchSource)}`;
            const data = await apiRequest(url);
            const docs = Array.isArray(data.results) ? data.results : [];

            if (docs.length === 0) {
                olStatus.textContent = 'No s’han trobat resultats. Prova amb un altre títol, autor o ISBN, o omple les dades manualment.';
                return;
            }

            olStatus.textContent = `S’han trobat ${docs.length} resultats. Clica un llibre per omplir automàticament el formulari:`;
            olResults.classList.remove('hidden');

            docs.forEach((doc) => {
                const title = doc.title || 'Sense títol';
                const author = doc.author || 'Autor desconegut';
                const year = doc.year || '';
                const pages = doc.pages || '';
                const isbn = doc.isbn || '';
                const coverSmall = doc.cover_small || '';
                const coverLarge = doc.cover_large || coverSmall;
                const sourceLabel = doc.source_label || 'Catàleg';
                const detectedGenres = Array.isArray(doc.genres) ? doc.genres : [];

                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'text-left bg-paper-50 hover:bg-forest-50 border border-paper-300 hover:border-forest-500 rounded-xl p-3 flex gap-3 items-start transition-all shadow-sm';
                card.innerHTML = `
                    <div class="w-12 h-[72px] rounded-md bg-paper-200 overflow-hidden shrink-0 flex items-center justify-center border border-paper-300">
                        ${coverSmall
                            ? `<img src="${escapeHtml(coverSmall)}" alt="" class="w-full h-full object-cover" onerror="this.remove()">`
                            : '<span class="text-[10px] text-ink-400">Sense foto</span>'}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-serif font-semibold text-sm text-ink-900 line-clamp-2 leading-snug">${escapeHtml(title)}</p>
                            <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-paper-200 text-ink-500 shrink-0">${escapeHtml(sourceLabel)}</span>
                        </div>
                        <p class="text-xs text-ink-500 truncate mt-0.5">${escapeHtml(author)}</p>
                        <p class="text-[11px] text-ink-400 mt-1">
                            ${[year ? `Any ${year}` : '', pages ? `${pages} pàg.` : '', detectedGenres.length > 0 ? detectedGenres.join(', ') : ''].filter(Boolean).join(' · ') || 'Dades bàsiques'}
                        </p>
                    </div>
                `;

                card.addEventListener('click', () => {
                    document.getElementById('title').value = title;
                    document.getElementById('author').value = author !== 'Autor desconegut' ? author : '';
                    if (pages) document.getElementById('page_count').value = String(pages);
                    if (year) document.getElementById('published_year').value = String(year);
                    if (isbn) document.getElementById('isbn').value = isbn;
                    checkDuplicatesNow();

                    if (coverLarge) {
                        coverUrlInput.value = coverLarge;
                        updateCoverPreview(coverLarge);
                    }

                    renderDetectedGenres(detectedGenres);
                    if (detectedGenres.length > 0 && genresInput.value.trim() === '') {
                        detectedGenres.forEach((g) => addGenreToInput(g));
                    }

                    olResults.classList.add('hidden');
                    olStatus.textContent = `Dades autocompletades amb «${title}». Pots revisar-les i ajustar el que vulguis.`;
                    showToast(`Dades carregades: «${title}»`);
                });

                olResults.appendChild(card);
            });
        } catch (err) {
            olStatus.textContent = 'No s’ha pogut consultar el catàleg ara mateix. Comprova la connexió o introdueix les dades a mà.';
            showToast(err.message, 'error');
        } finally {
            olBtn.disabled = false;
            olBtn.textContent = 'Cercar llibre';
        }
    }

    olBtn?.addEventListener('click', searchBookCatalog);
    olInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            searchBookCatalog();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const payload = {
            title: document.getElementById('title').value.trim(),
            author: document.getElementById('author').value.trim(),
            status: document.getElementById('status').value,
            format: document.getElementById('format').value,
            page_count: pageCountInput ? pageCountInput.value : '',
            chapter_count: chapterCountInput ? chapterCountInput.value : '',
            current_page: currentPageInput ? currentPageInput.value : '',
            series_name: document.getElementById('series_name')?.value.trim() || '',
            series_number: document.getElementById('series_number')?.value.trim() || '',
            is_owned: Boolean(isOwnedCheckbox?.checked),
            shelf_location: isOwnedCheckbox?.checked ? (document.getElementById('shelf_location')?.value.trim() || '') : '',
            lent_to: isOwnedCheckbox?.checked ? (document.getElementById('lent_to')?.value.trim() || '') : '',
            borrowed_from: !isOwnedCheckbox?.checked ? (document.getElementById('borrowed_from')?.value.trim() || '') : '',
            published_year: document.getElementById('published_year').value,
            isbn: document.getElementById('isbn').value.trim(),
            start_date: document.getElementById('start_date').value,
            end_date: document.getElementById('end_date').value,
            genres: genresInput.value.trim(),
            rating: ratingInput.value !== '' ? Number(ratingInput.value) : null,
            cover_url: coverUrlInput.value.trim(),
            review: document.getElementById('review').value,
            notes: document.getElementById('notes').value,
        };

        if (mode === 'create' && initialQuotesList) {
            const quotes = [];
            initialQuotesList.querySelectorAll('.initial-quote-row').forEach((row) => {
                const text = row.querySelector('.quote-text-field')?.value.trim() || '';
                const page = row.querySelector('.quote-page-field')?.value.trim() || '';
                if (text !== '') {
                    quotes.push({ text, page: page !== '' ? Number(page) : null });
                }
            });
            payload.quotes = quotes;
        }

        const originalBtnText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Guardant...';

        try {
            const endpoint = mode === 'edit'
                ? `/api/books/${encodeURIComponent(bookId)}`
                : '/api/books';
            const method = mode === 'edit' ? 'PUT' : 'POST';

            const res = await apiRequest(endpoint, {
                method,
                body: JSON.stringify(payload),
            });

            isSubmittingSuccess = true;
            cleanupUnusedSessionUploads(payload.cover_url, true);
            const savedId = res.book?.id || bookId;
            window.location.href = `/llibres/${encodeURIComponent(savedId)}`;
        } catch (err) {
            showToast(err.message, 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = originalBtnText;
        }
    });
});
