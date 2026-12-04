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

    function initThemeToggle() {
        const btn = document.getElementById('theme-toggle-btn');
        if (!btn) return;

        function syncButtonLabels() {
            const isDark = document.documentElement.classList.contains('dark');
            const label = isDark ? 'Canviar a mode clar (paper)' : 'Canviar a mode nocturn';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        }

        syncButtonLabels();

        btn.addEventListener('click', () => {
            const nextDark = !document.documentElement.classList.contains('dark');
            document.documentElement.classList.toggle('dark', nextDark);
            try {
                localStorage.setItem('neusiireads_theme', nextDark ? 'dark' : 'light');
            } catch (_) {}
            syncButtonLabels();
        });
    }

    document.addEventListener('DOMContentLoaded', initThemeToggle);

    return {
        escapeHtml,
        formatRating,
        getLocalIsoDate,
        showToast,
        apiRequest,
        createStarPicker,
    };
})();
