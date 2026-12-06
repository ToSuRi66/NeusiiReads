/**
 * Lògica interactiva de la pàgina de Còpies de seguretat i Paperera (`/copies`).
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const { showToast, apiRequest } = window.NeusiiApp;

    // 1. Crear instantània local manual
    const createBackupBtn = document.getElementById('create-local-backup-btn');
    createBackupBtn?.addEventListener('click', async () => {
        const originalText = createBackupBtn.textContent;
        createBackupBtn.disabled = true;
        createBackupBtn.textContent = 'Creant còpia...';

        try {
            const res = await apiRequest('/api/backups', { method: 'POST' });
            showToast(res.message || 'Còpia creada correctament.');
            setTimeout(() => window.location.reload(), 600);
        } catch (err) {
            showToast(err.message, 'error');
            createBackupBtn.disabled = false;
            createBackupBtn.textContent = originalText;
        }
    });

    // 2. Restaurar des d'un fitxer .zip o .db pujat
    const restoreUploadForm = document.getElementById('restore-upload-form');
    const restoreFileInput = document.getElementById('restore-file-input');
    const restoreUploadBtn = document.getElementById('restore-upload-btn');

    restoreUploadForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const file = restoreFileInput?.files?.[0];
        if (!file) return;

        const confirmed = window.confirm(
            `Vols restaurar la còpia «${file.name}»? Es guardarà primer una còpia automàtica d’emergència de l’estat actual.`
        );
        if (!confirmed) return;

        const formData = new FormData();
        formData.append('backup', file);

        const originalText = restoreUploadBtn.textContent;
        restoreUploadBtn.disabled = true;
        restoreUploadBtn.textContent = 'Restaurant...';

        try {
            const res = await apiRequest('/api/backups/restore-upload', {
                method: 'POST',
                body: formData,
            });
            showToast(res.message || 'Còpia restaurada correctament.');
            setTimeout(() => window.location.reload(), 1000);
        } catch (err) {
            showToast(err.message, 'error');
            restoreUploadBtn.disabled = false;
            restoreUploadBtn.textContent = originalText;
        }
    });

    // 3. Restaurar una còpia local de data/backups/
    document.querySelectorAll('[data-restore-local]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const filename = btn.dataset.restoreLocal;
            if (!filename) return;

            const confirmed = window.confirm(
                `Vols restaurar la còpia «${filename}»? Abans es crearà una còpia de seguretat de l’estat actual per si vols tornar enrere.`
            );
            if (!confirmed) return;

            btn.disabled = true;
            try {
                const res = await apiRequest('/api/backups/restore-local', {
                    method: 'POST',
                    body: JSON.stringify({ filename }),
                });
                showToast(res.message || 'Restauració completada.');
                setTimeout(() => window.location.reload(), 900);
            } catch (err) {
                showToast(err.message, 'error');
                btn.disabled = false;
            }
        });
    });

    // 4. Restaurar llibre des de la Paperera
    document.querySelectorAll('[data-restore-book]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.restoreBook;
            if (!id) return;

            btn.disabled = true;
            try {
                const res = await apiRequest(`/api/books/${encodeURIComponent(id)}/restore`, {
                    method: 'POST',
                });
                showToast(res.message || 'Llibre restaurat!');
                const row = document.querySelector(`[data-trashed-id="${id}"]`);
                row?.remove();
                setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                showToast(err.message, 'error');
                btn.disabled = false;
            }
        });
    });

    // 5. Eliminar definitivament un llibre de la Paperera
    document.querySelectorAll('[data-permanent-delete-book]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.permanentDeleteBook;
            const title = btn.dataset.bookTitle || 'aquest llibre';
            if (!id) return;

            const confirmed = window.confirm(
                `Eliminar definitivament «${title}»? Aquesta acció l’esborrarà per sempre (tot i que romandrà a les còpies anteriors).`
            );
            if (!confirmed) return;

            btn.disabled = true;
            try {
                const res = await apiRequest(`/api/books/${encodeURIComponent(id)}/permanent`, {
                    method: 'DELETE',
                });
                showToast(res.message || 'Eliminat definitivament.');
                const row = document.querySelector(`[data-trashed-id="${id}"]`);
                row?.remove();
                setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                showToast(err.message, 'error');
                btn.disabled = false;
            }
        });
    });

    // 6. Netejar portades òrfenes (no referenciades per cap llibre actiu ni a la paperera)
    const cleanupOrphansBtn = document.getElementById('cleanup-orphans-btn');
    cleanupOrphansBtn?.addEventListener('click', async () => {
        const count = Number(cleanupOrphansBtn.dataset.orphanCount || 0);
        const confirmed = window.confirm(
            `Vols eliminar ${count === 1 ? '1 portada òrfena' : `${count} portades òrfenes`} de data/uploads/? Cap llibre actiu ni de la paperera les fa servir.`
        );
        if (!confirmed) return;

        const originalText = cleanupOrphansBtn.textContent;
        cleanupOrphansBtn.disabled = true;
        cleanupOrphansBtn.textContent = 'Netejant...';

        try {
            const res = await apiRequest('/api/backups/cleanup-orphans', { method: 'POST' });
            showToast(res.message || 'Portades òrfenes netejades.');
            setTimeout(() => window.location.reload(), 700);
        } catch (err) {
            showToast(err.message, 'error');
            cleanupOrphansBtn.disabled = false;
            cleanupOrphansBtn.textContent = originalText;
        }
    });
});
