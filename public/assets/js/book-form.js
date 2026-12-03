/**
 * Lògica del formulari d'afegir/editar llibres (`/llibres/nou` i `/llibres/{id}/editar`):
 * - Cerca a Open Library via `fetch()`.
 * - Pujada de portada pròpia a `POST /api/uploads`.
 * - Enviament JSON cap a `POST /api/books` o `PUT /api/books/{id}`.
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const { escapeHtml, formatRating, showToast, apiRequest, createStarPicker } = window.NeusiiApp;

    const form = document.getElementById('book-form');
    if (!form) return;

    const mode = form.dataset.mode || 'create';
    const bookId = form.dataset.bookId || '';

    const olInput = document.getElementById('ol-search-input');
    const olBtn = document.getElementById('ol-search-btn');
    const olStatus = document.getElementById('ol-search-status');
    const olResults = document.getElementById('ol-results');

    const coverFileInput = document.getElementById('cover-file-input');
    const coverUploadLabel = document.getElementById('cover-upload-label');
    const coverUrlInput = document.getElementById('cover_url');
    const coverPreviewImg = document.getElementById('cover-preview-img');
    const coverPlaceholder = document.getElementById('cover-preview-placeholder');
    const coverClearBtn = document.getElementById('cover-clear-btn');

    const ratingInput = document.getElementById('rating');
    const starPickerEl = document.getElementById('star-picker');
    const ratingLabel = document.getElementById('rating-label');
    const ratingClearBtn = document.getElementById('rating-clear-btn');

    const genresInput = document.getElementById('genres');
    const genreChips = document.querySelectorAll('[data-genre-chip]');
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

    genreChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            const genreToAdd = chip.dataset.genreChip;
            if (!genreToAdd) return;

            const current = genresInput.value
                .split(',')
                .map((g) => g.trim())
                .filter(Boolean);

            const alreadyExists = current.some((g) => g.toLowerCase() === genreToAdd.toLowerCase());
            if (!alreadyExists) {
                current.push(genreToAdd);
                genresInput.value = current.join(', ');
            }
        });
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

    async function searchOpenLibrary() {
        const query = olInput.value.trim();
        if (query.length < 2) {
            showToast('Escriu almenys 2 caràcters per cercar a Open Library.', 'info');
            return;
        }

        olBtn.disabled = true;
        olBtn.textContent = 'Cercant...';
        olStatus.classList.remove('hidden');
        olStatus.textContent = 'Consultant el catàleg d’Open Library...';
        olResults.classList.add('hidden');
        olResults.innerHTML = '';

        try {
            const cleanedIsbn = query.replace(/[-\s]/g, '');
            const isIsbn = /^(97[89])?\d{9}[\dXx]$/.test(cleanedIsbn);
            const param = isIsbn
                ? `isbn=${encodeURIComponent(cleanedIsbn)}`
                : `q=${encodeURIComponent(query)}`;

            const fields = 'key,title,author_name,first_publish_year,number_of_pages_median,cover_i,isbn,subject';
            const url = `https://openlibrary.org/search.json?${param}&limit=6&fields=${fields}`;

            const response = await fetch(url);
            if (!response.ok) {
                throw new Error('Open Library no respon ara mateix.');
            }

            const data = await response.json();
            const docs = Array.isArray(data.docs) ? data.docs : [];

            if (docs.length === 0) {
                olStatus.textContent = 'No s’han trobat resultats a Open Library. Pots omplir les dades manualment.';
                return;
            }

            olStatus.textContent = `S’han trobat ${docs.length} resultats. Clica un llibre per omplir automàticament el formulari:`;
            olResults.classList.remove('hidden');

            docs.forEach((doc) => {
                const title = doc.title || 'Sense títol';
                const author = Array.isArray(doc.author_name) && doc.author_name.length > 0
                    ? doc.author_name.slice(0, 2).join(', ')
                    : 'Autor desconegut';
                const year = doc.first_publish_year || '';
                const pages = doc.number_of_pages_median || '';
                const isbn = Array.isArray(doc.isbn) && doc.isbn.length > 0 ? doc.isbn[0] : '';
                const coverSmall = doc.cover_i
                    ? `https://covers.openlibrary.org/b/id/${doc.cover_i}-M.jpg`
                    : (isbn ? `https://covers.openlibrary.org/b/isbn/${encodeURIComponent(isbn)}-M.jpg?default=false` : '');
                const coverLarge = doc.cover_i
                    ? `https://covers.openlibrary.org/b/id/${doc.cover_i}-L.jpg`
                    : (isbn ? `https://covers.openlibrary.org/b/isbn/${encodeURIComponent(isbn)}-L.jpg?default=false` : '');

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
                        <p class="font-serif font-semibold text-sm text-ink-900 line-clamp-2 leading-snug">${escapeHtml(title)}</p>
                        <p class="text-xs text-ink-500 truncate mt-0.5">${escapeHtml(author)}</p>
                        <p class="text-[11px] text-ink-400 mt-1">
                            ${[year ? `Any ${year}` : '', pages ? `${pages} pàg.` : ''].filter(Boolean).join(' · ') || 'Dades bàsiques'}
                        </p>
                    </div>
                `;

                card.addEventListener('click', () => {
                    document.getElementById('title').value = title;
                    document.getElementById('author').value = author !== 'Autor desconegut' ? author : '';
                    if (pages) document.getElementById('page_count').value = String(pages);
                    if (year) document.getElementById('published_year').value = String(year);
                    if (isbn) document.getElementById('isbn').value = isbn;

                    if (coverLarge) {
                        coverUrlInput.value = coverLarge;
                        updateCoverPreview(coverLarge);
                    }

                    olResults.classList.add('hidden');
                    olStatus.textContent = `Dades autocompletades amb «${title}». Pots revisar-les i ajustar el que vulguis.`;
                    showToast(`Dades carregades: «${title}»`);
                });

                olResults.appendChild(card);
            });
        } catch (err) {
            olStatus.textContent = 'No s’ha pogut connectar amb Open Library. Comprova la connexió o introdueix les dades a mà.';
            showToast(err.message, 'error');
        } finally {
            olBtn.disabled = false;
            olBtn.textContent = 'Cercar llibre';
        }
    }

    olBtn?.addEventListener('click', searchOpenLibrary);
    olInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            searchOpenLibrary();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const payload = {
            title: document.getElementById('title').value.trim(),
            author: document.getElementById('author').value.trim(),
            status: document.getElementById('status').value,
            format: document.getElementById('format').value,
            page_count: document.getElementById('page_count').value,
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
