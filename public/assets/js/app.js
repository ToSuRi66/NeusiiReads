/**
 * Utilitats globals compartides per a totes les vistes de NeusiiReads.
 * Conté: escapat segur contra XSS al client, notificacions (toasts),
 * wrapper de `fetch` per a l'API REST i selector interactiu de mitges estrelles.
 */

window.NeusiiApp = (() => {
    'use strict';

    function escapeHtml(text) {
        const str = String(text ?? '');
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        };
        return str.replace(/[&<>"']/g, (char) => map[char]);
    }

    function formatRating(rating) {
        if (rating === null || rating === undefined || rating === '') return '';
        const num = Number(rating);
        if (Number.isNaN(num)) return '';
        return Number.isInteger(num) ? String(num) : num.toFixed(1).replace('.', ',');
    }

    function getLocalIsoDate(offsetDays = 0) {
        const d = new Date();
        d.setDate(d.getDate() + offsetDays);
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        const styles = {
            success: 'bg-forest-700 text-paper-50 border-forest-600',
            error: 'bg-terracotta-700 text-paper-50 border-terracotta-600',
            info: 'bg-ink-900 text-paper-50 border-ink-700',
        };

        const toast = document.createElement('div');
        toast.className = `toast-enter pointer-events-auto px-4 py-3 rounded-xl border shadow-lg text-sm font-medium flex items-center justify-between gap-3 ${styles[type] || styles.info}`;
        toast.innerHTML = `<span>${escapeHtml(message)}</span>`;

        container.appendChild(toast);

        setTimeout(() => {
            toast.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(6px)';
            setTimeout(() => toast.remove(), 260);
        }, 3200);
    }

    async function apiRequest(url, options = {}) {
        const config = {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(options.body && !(options.body instanceof FormData)
                    ? { 'Content-Type': 'application/json' }
                    : {}),
                ...(options.headers || {}),
            },
            ...options,
        };

        const response = await fetch(url, config);
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(data.error || 'S’ha produït un error de comunicació amb el servidor.');
        }

        return data;
    }

    function createStarPicker(container, opts) {
        const sizeClass = opts.sizeClass || 'w-7 h-7';
        const instanceId = Math.random().toString(36).slice(2, 7);
        let currentValue = opts.initialValue !== null && opts.initialValue !== '' && !Number.isNaN(Number(opts.initialValue))
            ? Number(opts.initialValue)
            : null;
        let hoverValue = null;

        function buildStarSvg(starIndex, activeValue) {
            const val = activeValue ?? 0;
            const clipId = `picker-half-${instanceId}-${starIndex}`;

            if (val >= starIndex) {
                return `<svg class="${sizeClass} text-amberstar-500 transition-transform" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>`;
            }

            if (val >= starIndex - 0.5) {
                return `<svg class="${sizeClass} text-amberstar-500 transition-transform" viewBox="0 0 24 24" aria-hidden="true">
                    <defs><clipPath id="${clipId}"><rect x="0" y="0" width="12" height="24"/></clipPath></defs>
                    <path class="text-paper-300" fill="currentColor" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                    <path fill="currentColor" clip-path="url(#${clipId})" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>`;
            }

            return `<svg class="${sizeClass} text-paper-300 transition-transform" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>`;
        }

        // Construïm els botons un sol cop (no destruir-los en hover evita que es perdin clics o tocs)
        const starSlots = [];
        const buttons = [];
        container.innerHTML = '';

        function updateVisuals() {
            const activeValue = hoverValue !== null ? hoverValue : currentValue;
            starSlots.forEach((slot, idx) => {
                slot.innerHTML = buildStarSvg(idx + 1, activeValue);
            });
            buttons.forEach(({ btn, val }) => {
                btn.setAttribute('aria-pressed', currentValue === val ? 'true' : 'false');
            });
        }

        function createHalfButton(val, sideClass, ariaLabel) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `star-picker-half ${sideClass}`;
            btn.setAttribute('aria-label', ariaLabel);
            btn.addEventListener('pointerenter', (event) => {
                if (event.pointerType === 'mouse') {
                    hoverValue = val;
                    updateVisuals();
                }
            });
            btn.addEventListener('click', () => {
                currentValue = currentValue === val ? null : val;
                hoverValue = null;
                updateVisuals();
                opts.onChange(currentValue);
            });
            buttons.push({ btn, val });
            return btn;
        }

        for (let i = 1; i <= 5; i++) {
            const wrapper = document.createElement('span');
            wrapper.className = 'star-picker-item';

            const svgSlot = document.createElement('span');
            svgSlot.className = 'inline-flex pointer-events-none';
            starSlots.push(svgSlot);

            const leftBtn = createHalfButton(i - 0.5, 'left', `${formatRating(i - 0.5)} estrelles`);
            const rightBtn = createHalfButton(i, 'right', `${i} estrelles`);

            wrapper.appendChild(svgSlot);
            wrapper.appendChild(leftBtn);
            wrapper.appendChild(rightBtn);
            container.appendChild(wrapper);
        }

        container.addEventListener('pointerleave', () => {
            if (hoverValue !== null) {
                hoverValue = null;
                updateVisuals();
            }
        });

        updateVisuals();

        return {
            setValue(val) {
                currentValue = val;
                hoverValue = null;
                updateVisuals();
            },
            getValue() {
                return currentValue;
            },
        };
    }

    const PALETTE_THEME_COLORS = {
        cyan: '#27d3f5',
        paper: '#2f5241',
        lavender: '#8b5cf6',
        coral: '#f43f5e',
        emerald: '#10b981',
    };

    function applyPalette(paletteName) {
        const valid = Object.prototype.hasOwnProperty.call(PALETTE_THEME_COLORS, paletteName)
            ? paletteName
            : 'cyan';
        document.documentElement.dataset.palette = valid;
        const meta = document.getElementById('meta-theme-color');
        if (meta) meta.setAttribute('content', PALETTE_THEME_COLORS[valid]);
        try {
            localStorage.setItem('neusiireads_palette', valid);
        } catch (_) {}
        return valid;
    }

    function applyDarkMode(isDark) {
        document.documentElement.classList.toggle('dark', isDark);
        try {
            localStorage.setItem('neusiireads_theme', isDark ? 'dark' : 'light');
        } catch (_) {}
    }

    function initThemeAndAppearance() {
        const themeBtn = document.getElementById('theme-toggle-btn');
        const openModalBtn = document.getElementById('appearance-open-btn');
        const modal = document.getElementById('appearance-modal');
        const closeModalBtn = document.getElementById('appearance-close-btn');
        const modeButtons = Array.from(document.querySelectorAll('[data-appearance-mode]'));
        const paletteButtons = Array.from(document.querySelectorAll('[data-palette-option]'));

        function syncAppearanceUI() {
            const isDark = document.documentElement.classList.contains('dark');
            const activePalette = document.documentElement.dataset.palette || 'cyan';

            if (themeBtn) {
                const label = isDark ? 'Canviar a mode clar' : 'Canviar a mode nocturn';
                themeBtn.setAttribute('aria-label', label);
                themeBtn.setAttribute('title', label);
                themeBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            }

            modeButtons.forEach((btn) => {
                const selected = (btn.dataset.appearanceMode === 'dark') === isDark;
                btn.className = selected
                    ? 'px-3 py-2 rounded-xl border text-xs font-semibold transition-colors bg-forest-600 text-paper-50 border-forest-600'
                    : 'px-3 py-2 rounded-xl border text-xs font-semibold transition-colors bg-paper-100 text-ink-700 border-paper-300 hover:bg-paper-200';
            });

            paletteButtons.forEach((btn) => {
                const selected = btn.dataset.paletteOption === activePalette;
                btn.className = selected
                    ? 'flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border text-left transition-all border-forest-500 bg-forest-50/70 shadow-sm'
                    : 'flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border text-left transition-all border-paper-300 bg-paper-100/60 hover:bg-paper-200/70';
                const check = btn.querySelector('[data-palette-check]');
                if (check) check.classList.toggle('hidden', !selected);
            });
        }

        syncAppearanceUI();

        themeBtn?.addEventListener('click', () => {
            applyDarkMode(!document.documentElement.classList.contains('dark'));
            syncAppearanceUI();
        });

        openModalBtn?.addEventListener('click', () => {
            syncAppearanceUI();
            modal?.classList.remove('hidden');
        });

        closeModalBtn?.addEventListener('click', () => modal?.classList.add('hidden'));
        modal?.addEventListener('click', (event) => {
            if (event.target === modal) modal.classList.add('hidden');
        });

        modeButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                applyDarkMode(btn.dataset.appearanceMode === 'dark');
                syncAppearanceUI();
            });
        });

        paletteButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                applyPalette(btn.dataset.paletteOption || 'cyan');
                syncAppearanceUI();
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
            }
        });
    }

    function initGlobalSearch() {
        const openBtn = document.getElementById('global-search-open-btn');
        const modal = document.getElementById('global-search-modal');
        const closeBtn = document.getElementById('global-search-close-btn');
        const input = document.getElementById('global-search-input');
        const resultsEl = document.getElementById('global-search-results');
        if (!modal || !input || !resultsEl) return;

        let searchTimer = null;
        let activeIdx = -1;

        function openSearch() {
            modal.classList.remove('hidden');
            input.focus();
            input.select();
        }

        function closeSearch() {
            modal.classList.add('hidden');
            activeIdx = -1;
        }

        function highlightActiveResult() {
            const links = Array.from(resultsEl.querySelectorAll('a[data-gs-item]'));
            links.forEach((link, idx) => {
                const isActive = idx === activeIdx;
                link.classList.toggle('bg-forest-50', isActive);
                link.classList.toggle('border-forest-500', isActive);
                if (isActive) link.scrollIntoView({ block: 'nearest' });
            });
        }

        function renderEmptyPrompt() {
            activeIdx = -1;
            resultsEl.innerHTML = `
                <p class="text-xs text-ink-400 px-2 py-4 text-center">
                    Escriu almenys 2 caràcters per cercar a tota la biblioteca (llibres, sagues, cites i ubicacions de casa).
                </p>
            `;
        }

        function renderResults(data) {
            activeIdx = -1;
            const r = data.results || {};
            const books = Array.isArray(r.books) ? r.books : [];
            const series = Array.isArray(r.series) ? r.series : [];
            const quotes = Array.isArray(r.quotes) ? r.quotes : [];
            const locations = Array.isArray(r.locations) ? r.locations : [];

            if (books.length === 0 && series.length === 0 && quotes.length === 0 && locations.length === 0) {
                resultsEl.innerHTML = '<p class="text-xs text-ink-400 px-2 py-6 text-center">No s’ha trobat cap coincidència.</p>';
                return;
            }

            let html = '';

            if (books.length > 0) {
                html += '<div><p class="px-2 pb-1 text-[11px] uppercase tracking-wider font-semibold text-ink-400">Llibres</p><div class="space-y-1">';
                books.forEach((b) => {
                    const extras = [
                        b.status_label,
                        b.series_label || '',
                        b.is_owned ? (b.shelf_location ? `A casa (${b.shelf_location})` : 'A casa') : '',
                        b.lent_to ? `Prestat a ${b.lent_to}` : '',
                        b.borrowed_from ? `Prestat per ${b.borrowed_from}` : '',
                    ].filter(Boolean).join(' · ');
                    const thumb = b.cover_url
                        ? `<img src="${escapeHtml(b.cover_url)}" alt="" class="w-8 h-12 rounded object-cover shrink-0 bg-paper-200">`
                        : '<div class="w-8 h-12 rounded bg-forest-600/20 shrink-0"></div>';
                    html += `
                        <a data-gs-item href="/llibres/${encodeURIComponent(b.id)}"
                           class="flex items-center gap-3 px-2.5 py-2 rounded-xl border border-transparent hover:bg-forest-50 hover:border-forest-200 transition-colors">
                            ${thumb}
                            <div class="min-w-0 flex-1">
                                <p class="font-serif text-sm font-semibold text-ink-900 truncate">${escapeHtml(b.title)}</p>
                                <p class="text-xs text-ink-500 truncate">${escapeHtml(b.author)}</p>
                                <p class="text-[11px] text-ink-400 truncate">${escapeHtml(extras)}</p>
                            </div>
                        </a>
                    `;
                });
                html += '</div></div>';
            }

            if (series.length > 0) {
                html += '<div><p class="px-2 pb-1 text-[11px] uppercase tracking-wider font-semibold text-ink-400">Sagues</p><div class="space-y-1">';
                series.forEach((s) => {
                    html += `
                        <a data-gs-item href="/?saga=${encodeURIComponent(s.name)}"
                           class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-transparent hover:bg-forest-50 hover:border-forest-200 transition-colors">
                            <span class="text-xs font-semibold text-forest-700 truncate">${escapeHtml(s.name)}</span>
                            <span class="text-[11px] text-ink-400 shrink-0">${escapeHtml(s.count)} ${Number(s.count) === 1 ? 'llibre' : 'llibres'}</span>
                        </a>
                    `;
                });
                html += '</div></div>';
            }

            if (quotes.length > 0) {
                html += '<div><p class="px-2 pb-1 text-[11px] uppercase tracking-wider font-semibold text-ink-400">Cites</p><div class="space-y-1">';
                quotes.forEach((q) => {
                    html += `
                        <a data-gs-item href="/llibres/${encodeURIComponent(q.book_id)}"
                           class="block px-3 py-2 rounded-xl border border-transparent hover:bg-forest-50 hover:border-forest-200 transition-colors">
                            <p class="font-serif italic text-xs text-ink-900 line-clamp-2">«${escapeHtml(q.text)}»</p>
                            <p class="text-[11px] text-ink-400 mt-0.5 truncate">${escapeHtml(q.book_title)} · ${escapeHtml(q.book_author)}</p>
                        </a>
                    `;
                });
                html += '</div></div>';
            }

            if (locations.length > 0) {
                html += '<div><p class="px-2 pb-1 text-[11px] uppercase tracking-wider font-semibold text-ink-400">Ubicacions a casa</p><div class="space-y-1">';
                locations.forEach((loc) => {
                    html += `
                        <a data-gs-item href="/casa"
                           class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-transparent hover:bg-forest-50 hover:border-forest-200 transition-colors">
                            <span class="text-xs font-medium text-ink-900 truncate">${escapeHtml(loc.name)}</span>
                            <span class="text-[11px] text-ink-400 shrink-0">${escapeHtml(loc.count)} a casa</span>
                        </a>
                    `;
                });
                html += '</div></div>';
            }

            resultsEl.innerHTML = html;
        }

        async function runGlobalSearch() {
            const q = input.value.trim();
            if (q.length < 2) {
                renderEmptyPrompt();
                return;
            }
            resultsEl.innerHTML = '<p class="text-xs text-ink-400 px-2 py-4 text-center">Cercant...</p>';
            try {
                const data = await apiRequest(`/api/search?q=${encodeURIComponent(q)}`);
                if (input.value.trim() === q) {
                    renderResults(data);
                }
            } catch (err) {
                resultsEl.innerHTML = `<p class="text-xs text-terracotta-600 px-2 py-4 text-center">${escapeHtml(err.message)}</p>`;
            }
        }

        openBtn?.addEventListener('click', openSearch);
        closeBtn?.addEventListener('click', closeSearch);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeSearch();
        });

        input.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(runGlobalSearch, 220);
        });

        input.addEventListener('keydown', (event) => {
            const links = Array.from(resultsEl.querySelectorAll('a[data-gs-item]'));
            if (event.key === 'ArrowDown' && links.length > 0) {
                event.preventDefault();
                activeIdx = (activeIdx + 1) % links.length;
                highlightActiveResult();
            } else if (event.key === 'ArrowUp' && links.length > 0) {
                event.preventDefault();
                activeIdx = activeIdx <= 0 ? links.length - 1 : activeIdx - 1;
                highlightActiveResult();
            } else if (event.key === 'Enter' && activeIdx >= 0 && links[activeIdx]) {
                event.preventDefault();
                window.location.href = links[activeIdx].getAttribute('href');
            }
        });

        document.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                if (modal.classList.contains('hidden')) {
                    openSearch();
                } else {
                    closeSearch();
                }
            } else if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeSearch();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initThemeAndAppearance();
        initGlobalSearch();
    });

    return {
        escapeHtml,
        formatRating,
        getLocalIsoDate,
        showToast,
        apiRequest,
        createStarPicker,
    };
})();
