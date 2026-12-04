<?php
/**
 * Vista de Còpies de seguretat, Restauració i Paperera (`app/Views/backups/index.php`).
 * Rep `$backups`, `$trashedBooks` i `$activeCount` des de `BackupController::index()`.
 */

declare(strict_types=1);
?>

<div class="max-w-5xl mx-auto space-y-5 sm:space-y-7">
    <!-- Capçalera -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 sm:gap-4">
        <div>
            <p class="text-[11px] sm:text-xs uppercase tracking-[0.2em] text-forest-600 font-semibold mb-1">Protecció del diari</p>
            <h1 class="font-serif text-2xl sm:text-4xl font-semibold text-ink-900">
                Còpies de seguretat i paperera
            </h1>
        </div>
        <a href="/" class="hidden sm:inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-forest-700 transition-colors">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            <span>Tornar a la prestatgeria</span>
        </a>
    </div>

    <!-- Banner de tranquil·litat -->
    <section class="bg-forest-50 border border-forest-200 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row items-start gap-3 sm:gap-4">
        <div class="w-10 h-10 rounded-xl bg-forest-600 text-paper-50 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                <path d="m9 12 2 2 4-4"/>
            </svg>
        </div>
        <div class="text-sm text-forest-700 leading-relaxed min-w-0">
            <p class="font-semibold text-ink-900">Les teves lectures estan protegides automàticament</p>
            <p class="mt-1 text-ink-700 text-xs sm:text-sm">
                NeusiiReads crea automàticament una còpia diària segura (amb <code>VACUUM INTO</code>), fa una còpia extra abans de qualsevol actualització de la base de dades i guarda els llibres esborrats a la paperera perquè res no es perdi per error.
                Per protegir-te també davant d'una avaria de l'ordinador, descarrega de tant en tant la còpia completa <code>.zip</code> i desa-la al núvol (Google Drive, iCloud o USB).
            </p>
        </div>
    </section>

    <!-- Targetes principals: Descarregar ZIP + Restaurar fitxer -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
        <!-- Exportar còpia completa (.zip) -->
        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-6 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="font-serif text-xl font-semibold text-ink-900">Descarregar còpia completa (.zip)</h2>
                <p class="text-sm text-ink-500 mt-1.5 leading-relaxed">
                    Inclou la base de dades completa (<strong><?= (int) $activeCount ?></strong> <?= (int) $activeCount === 1 ? 'llibre actiu' : 'llibres actius' ?>), totes les portades pujades manualment i un fitxer <code>diari_lectura.json</code> llegible per sempre.
                </p>
            </div>
            <div class="mt-5 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5">
                <a href="/copies/descarregar-zip"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-forest-600 text-paper-50 text-sm font-medium hover:bg-forest-700 shadow-sm transition-colors">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" x2="12" y1="15" y2="3"/>
                    </svg>
                    <span>Descarregar còpia (.zip)</span>
                </a>

                <button type="button"
                        id="create-local-backup-btn"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-paper-300 bg-paper-100 text-ink-700 text-sm font-medium hover:bg-paper-200 transition-colors">
                    <span>Crear instantània local</span>
                </button>
            </div>
        </section>

        <!-- Restaurar còpia des d'un fitxer -->
        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-6 shadow-sm flex flex-col justify-between min-w-0">
            <div>
                <h2 class="font-serif text-xl font-semibold text-ink-900">Restaurar des d'un fitxer</h2>
                <p class="text-sm text-ink-500 mt-1.5 leading-relaxed">
                    Puja una còpia <code>.zip</code> o <code>.db</code> guardada anteriorment. Abans de restaurar, es crearà automàticament una còpia d'emergència de l'estat actual.
                </p>
            </div>
            <form id="restore-upload-form" class="mt-5 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 min-w-0">
                <input type="file"
                       id="restore-file-input"
                       accept=".zip,.db,.sqlite"
                       required
                       class="w-full min-w-0 flex-1 text-xs text-ink-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-paper-200 file:text-ink-900 hover:file:bg-paper-300 cursor-pointer">
                <button type="submit"
                        id="restore-upload-btn"
                        class="px-4 py-2.5 rounded-xl bg-terracotta-600 text-paper-50 text-sm font-medium hover:bg-terracotta-700 transition-colors shrink-0">
                    Restaurar
                </button>
            </form>
        </section>
    </div>

    <!-- Paperera de llibres eliminats -->
    <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-6 shadow-sm">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-paper-200 mb-4">
            <div class="min-w-0">
                <h2 class="font-serif text-xl sm:text-2xl font-semibold text-ink-900">Paperera de llibres</h2>
                <p class="text-xs text-ink-400 mt-0.5">Els llibres eliminats es guarden aquí perquè els puguis recuperar en qualsevol moment</p>
            </div>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-paper-200 text-ink-700 shrink-0">
                <?= count($trashedBooks) ?> <?= count($trashedBooks) === 1 ? 'llibre' : 'llibres' ?>
            </span>
        </div>

        <?php if (empty($trashedBooks)): ?>
            <p class="text-sm text-ink-400 italic py-3">La paperera és buida.</p>
        <?php else: ?>
            <div class="divide-y divide-paper-200" id="trash-list">
                <?php foreach ($trashedBooks as $trashed): ?>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3" data-trashed-id="<?= (int) $trashed['id'] ?>">
                        <div class="min-w-0">
                            <p class="font-serif font-semibold text-base text-ink-900 break-words"><?= e($trashed['title']) ?></p>
                            <p class="text-xs text-ink-500">
                                <?= e($trashed['author']) ?>
                                <?php if (!empty($trashed['deleted_at'])): ?>
                                    · Mogut a la paperera el <?= e(formatUtcTimestampLocal((string) $trashed['deleted_at'])) ?>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto shrink-0">
                            <button type="button"
                                    data-restore-book="<?= (int) $trashed['id'] ?>"
                                    class="flex-1 sm:flex-none text-center px-3.5 py-2 sm:py-1.5 rounded-lg bg-forest-600 text-paper-50 text-xs font-medium hover:bg-forest-700 transition-colors">
                                Restaurar llibre
                            </button>
                            <button type="button"
                                    data-permanent-delete-book="<?= (int) $trashed['id'] ?>"
                                    data-book-title="<?= e($trashed['title']) ?>"
                                    class="flex-1 sm:flex-none text-center px-3 py-2 sm:py-1.5 rounded-lg border border-terracotta-200 text-terracotta-700 text-xs font-medium hover:bg-terracotta-50 transition-colors">
                                Eliminar definitivament
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Historial de còpies automàtiques locals -->
    <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-6 shadow-sm">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-paper-200 mb-4">
            <div class="min-w-0">
                <h2 class="font-serif text-xl sm:text-2xl font-semibold text-ink-900">Còpies locals guardades</h2>
                <p class="text-xs text-ink-400 mt-0.5">Instantànies automàtiques i manuals dins <code>data/backups/</code></p>
            </div>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-paper-200 text-ink-700 shrink-0">
                <?= count($backups) ?> <?= count($backups) === 1 ? 'còpia' : 'còpies' ?>
            </span>
        </div>

        <?php if (empty($backups)): ?>
            <p class="text-sm text-ink-400 italic py-3">
                Encara no hi ha còpies locals guardades. Se'n crearà una automàticament tan bon punt afegeixis el primer llibre o cliquis «Crear instantània local».
            </p>
        <?php else: ?>
            <div class="divide-y divide-paper-200">
                <?php foreach ($backups as $backup): ?>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs sm:text-sm font-medium text-ink-900 break-all"><?= e($backup['filename']) ?></span>
                                <span class="text-[11px] px-2 py-0.5 rounded-full bg-paper-200 text-ink-700 font-medium shrink-0">
                                    <?= e($backup['type_label']) ?>
                                </span>
                            </div>
                            <p class="text-xs text-ink-400 mt-0.5">
                                <?= e($backup['date_human']) ?> · <?= e($backup['size_human']) ?>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto shrink-0">
                            <a href="/copies/descarregar/<?= e(rawurlencode($backup['filename'])) ?>"
                               class="flex-1 sm:flex-none text-center px-3 py-2 sm:py-1.5 rounded-lg border border-paper-300 bg-paper-100 text-ink-700 text-xs font-medium hover:bg-paper-200 transition-colors">
                                Descarregar .db
                            </a>
                            <button type="button"
                                    data-restore-local="<?= e($backup['filename']) ?>"
                                    class="flex-1 sm:flex-none text-center px-3 py-2 sm:py-1.5 rounded-lg bg-paper-200 text-ink-900 text-xs font-medium hover:bg-forest-600 hover:text-paper-50 transition-colors">
                                Restaurar aquesta versió
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
