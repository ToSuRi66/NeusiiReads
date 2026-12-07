/**
 * Interactivitat de la vista d'Estadístiques i Recap (`/estadistiques`):
 * - Edició en línia del repte anual de lectura (`PUT /api/goals/{year}`).
 * - Selector de mètrica del gràfic principal (Llibres vs Pàgines).
 * - Navegació ràpida de Recap mensual.
 * - Botó d'impressió / desat en PDF del Recap.
 */

(() => {
    'use strict';

    const { apiRequest, showToast } = window.NeusiiApp;

    const pageRoot = document.getElementById('stats-page');
    if (!pageRoot) return;

    // 1. Impressió / Desat a PDF del Recap (complet en 2 pàgines o Només Recap en 1 pàgina)
    const printBtn = document.getElementById('print-recap-btn');
    const printRecapOnlyBtn = document.getElementById('print-recap-only-btn');
    const recapTitleEl = document.querySelector('#recap-card .recap-hero-banner h2');

    let wasDarkBeforePrint = false;
    let originalTitleBeforePrint = document.title;
    let printStateActive = false;

    const enterPrintState = (recapOnly) => {
        if (!printStateActive) {
            wasDarkBeforePrint = document.documentElement.classList.contains('dark');
            originalTitleBeforePrint = document.title;
            printStateActive = true;
        }
        if (wasDarkBeforePrint) {
            document.documentElement.classList.remove('dark');
        }
        document.body.classList.toggle('print-recap-only', Boolean(recapOnly));
        const recapHeading = recapTitleEl ? recapTitleEl.textContent.trim() : 'Recap';
        document.title = recapOnly
            ? `${recapHeading} — NeusiiReads`
            : `${recapHeading} i Estadístiques — NeusiiReads`;
    };

    const restoreAfterPrint = () => {
        if (!printStateActive) return;
        document.body.classList.remove('print-recap-only');
        if (wasDarkBeforePrint) {
            document.documentElement.classList.add('dark');
        }
        document.title = originalTitleBeforePrint;
        wasDarkBeforePrint = false;
        printStateActive = false;
    };

    const waitForImages = async () => {
        const imgs = Array.from(pageRoot.querySelectorAll('img'));
        const pending = imgs.map((img) => {
            if (img.loading === 'lazy') {
                img.loading = 'eager';
            }
            if (img.complete && img.naturalWidth > 0) {
                return Promise.resolve();
            }
            return new Promise((resolve) => {
                const done = () => resolve();
                img.addEventListener('load', done, { once: true });
                img.addEventListener('error', done, { once: true });
            });
        });

        await Promise.race([
            Promise.all(pending),
            new Promise((resolve) => setTimeout(resolve, 1200)),
        ]);
    };

    const triggerPrint = async (recapOnly) => {
        if (printBtn) printBtn.disabled = true;
        if (printRecapOnlyBtn) printRecapOnlyBtn.disabled = true;
        try {
            await waitForImages();
            enterPrintState(recapOnly);
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            window.print();
        } finally {
            if (printBtn) printBtn.disabled = false;
            if (printRecapOnlyBtn) printRecapOnlyBtn.disabled = false;
        }
    };

    window.addEventListener('beforeprint', () => {
        if (!printStateActive) {
            enterPrintState(false);
        }
    });

    window.addEventListener('afterprint', restoreAfterPrint);

    if (printBtn) {
        printBtn.addEventListener('click', () => {
            triggerPrint(false);
        });
    }

    if (printRecapOnlyBtn) {
        printRecapOnlyBtn.addEventListener('click', () => {
            triggerPrint(true);
        });
    }

    // 2. Selector de mes per al Recap mensual
    const monthSelect = document.getElementById('stats-month-select');
    if (monthSelect) {
        monthSelect.addEventListener('change', () => {
            const year = monthSelect.dataset.year || '';
            const month = monthSelect.value;
            if (!year) return;

            const url = month
                ? `/estadistiques?any=${encodeURIComponent(year)}&mes=${encodeURIComponent(month)}`
                : `/estadistiques?any=${encodeURIComponent(year)}`;
            window.location.href = url;
        });
    }

    // 3. Alternança Llibres / Pàgines al gràfic de barres
    const metricButtons = document.querySelectorAll('[data-chart-metric]');
    const chartBars = document.querySelectorAll('[data-bar-books-pct]');

    const applyChartMetric = (metric) => {
        metricButtons.forEach((btn) => {
            const isActive = btn.dataset.chartMetric === metric;
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            btn.className = isActive
                ? 'px-3 py-1 rounded-lg text-xs font-semibold bg-forest-600 text-paper-50 shadow-sm transition-colors'
                : 'px-3 py-1 rounded-lg text-xs font-medium text-ink-500 hover:text-ink-900 transition-colors';
        });

        chartBars.forEach((bar) => {
            const pct = metric === 'pages'
                ? Number(bar.dataset.barPagesPct || 0)
                : Number(bar.dataset.barBooksPct || 0);
            const valueText = metric === 'pages'
                ? (bar.dataset.barPagesLabel || '0')
                : (bar.dataset.barBooksLabel || '0');

            const fill = bar.querySelector('[data-bar-fill]');
            const valueEl = bar.querySelector('[data-bar-value]');

            if (fill) {
                fill.style.height = `${pct > 0 ? Math.max(8, pct) : 0}%`;
            }
            if (valueEl) {
                valueEl.textContent = valueText;
                valueEl.classList.toggle('opacity-0', pct <= 0);
            }
        });
    };

    metricButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            applyChartMetric(btn.dataset.chartMetric || 'books');
        });
    });

    // 4. Edició en línia del repte anual de lectura
    const goalCard = document.getElementById('stats-goal-card');
    const goalEditBtn = document.getElementById('stats-goal-edit-btn');
    const goalForm = document.getElementById('stats-goal-form');
    const goalInput = document.getElementById('stats-goal-input');
    const goalCancelBtn = document.getElementById('stats-goal-cancel-btn');
    const goalSaveBtn = document.getElementById('stats-goal-save-btn');
    const goalValueDisplay = document.getElementById('stats-goal-value-display');
    const goalProgressWrap = document.getElementById('stats-goal-progress-wrap');
    const goalProgressBar = document.getElementById('stats-goal-progress-bar');
    const goalStatusText = document.getElementById('stats-goal-status-text');

    if (goalCard && goalEditBtn && goalForm && goalInput) {
        const goalYear = Number(goalCard.dataset.goalYear || new Date().getFullYear());
        const readCount = Number(goalCard.dataset.readCount || 0);

        const openForm = () => {
            goalForm.classList.remove('hidden');
            goalInput.focus();
            goalInput.select();
        };

        const closeForm = () => {
            goalForm.classList.add('hidden');
        };

        goalEditBtn.addEventListener('click', () => {
            if (goalForm.classList.contains('hidden')) {
                openForm();
            } else {
                closeForm();
            }
        });

        if (goalCancelBtn) {
            goalCancelBtn.addEventListener('click', closeForm);
        }

        goalForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const rawVal = goalInput.value.trim();
            const target = rawVal === '' ? null : Number(rawVal);

            if (target !== null && (!Number.isInteger(target) || target < 1 || target > 1000)) {
                showToast('Introdueix un objectiu entre 1 i 1000 llibres (o deixa-ho buit).', 'error');
                return;
            }

            if (goalSaveBtn) goalSaveBtn.disabled = true;

            try {
                const res = await apiRequest(`/api/goals/${goalYear}`, {
                    method: 'PUT',
                    body: JSON.stringify({ target_books: target }),
                });

                const savedTarget = res.target_books ?? null;
                goalInput.value = savedTarget !== null ? String(savedTarget) : '';

                if (savedTarget !== null && savedTarget > 0) {
                    const pct = Math.min(100, Math.round((readCount / savedTarget) * 100));
                    const reached = readCount >= savedTarget;
                    const remaining = Math.max(0, savedTarget - readCount);

                    if (goalValueDisplay) {
                        goalValueDisplay.innerHTML = `${readCount} <span class="text-lg font-normal text-ink-400">/ ${savedTarget} llibres</span>`;
                    }
                    if (goalProgressWrap) goalProgressWrap.classList.remove('hidden');
                    if (goalProgressBar) goalProgressBar.style.width = `${pct}%`;
                    if (goalStatusText) {
                        goalStatusText.textContent = reached
                            ? `Repte del ${goalYear} aconseguit! (${pct}%)`
                            : `${pct}% completat · Et falten ${remaining} ${remaining === 1 ? 'llibre' : 'llibres'}`;
                        goalStatusText.className = `text-xs font-medium ${reached ? 'text-forest-700' : 'text-ink-500'}`;
                    }
                    goalEditBtn.textContent = 'Canviar repte';
                    showToast(`Repte del ${goalYear} guardat: ${savedTarget} llibres.`, 'success');
                } else {
                    if (goalValueDisplay) {
                        goalValueDisplay.innerHTML = `${readCount} <span class="text-lg font-normal text-ink-400">llibres llegits el ${goalYear}</span>`;
                    }
                    if (goalProgressWrap) goalProgressWrap.classList.add('hidden');
                    if (goalStatusText) {
                        goalStatusText.textContent = 'Encara no has definit un objectiu per a aquest any.';
                        goalStatusText.className = 'text-xs text-ink-400';
                    }
                    goalEditBtn.textContent = 'Definir repte';
                    showToast(`Repte del ${goalYear} eliminat.`, 'info');
                }

                closeForm();
            } catch (error) {
                showToast(error.message || 'No s\'ha pogut guardar el repte.', 'error');
            } finally {
                if (goalSaveBtn) goalSaveBtn.disabled = false;
            }
        });
    }
})();
