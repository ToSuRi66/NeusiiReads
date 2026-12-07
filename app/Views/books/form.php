<?php
/**
 * Vista unificada del formulari per crear (`/llibres/nou`) o editar (`/llibres/{id}/editar`) un llibre.
 * Rep `$isEditing` (bool) i `$book` (array|null) des de `BookController`.
 */

declare(strict_types=1);

$requestedStatus = strtoupper(trim((string) ($_GET['estat'] ?? '')));
$defaultStatus = array_key_exists($requestedStatus, BOOK_STATUSES) ? $requestedStatus : 'PER_LLEGIR';
$currentStatus = $isEditing ? (string) $book['status'] : $defaultStatus;
$currentFormat = $isEditing ? (string) $book['format'] : 'PAPER';
$currentRating = $isEditing && $book['rating'] !== null ? (float) $book['rating'] : null;
$currentCover  = $isEditing && $book['cover_url'] !== null ? (string) $book['cover_url'] : '';
$currentGenres = $isEditing ? (string) $book['genres'] : '';
$usedGenres    = isset($usedGenres) && is_array($usedGenres) ? $usedGenres : [];
$suggestedKeys = array_flip(array_map(
    static fn(string $g): string => mb_strtolower($g, 'UTF-8'),
    SUGGESTED_GENRES
));
$customUsedGenres = array_values(array_filter(
    $usedGenres,
    static fn(string $g): bool => !isset($suggestedKeys[mb_strtolower($g, 'UTF-8')])
));
$backUrl       = $isEditing ? '/llibres/' . (int) $book['id'] : '/';
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-5">
        <a href="<?= e($backUrl) ?>"
           class="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-forest-700 transition-colors">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            <span><?= $isEditing ? 'Tornar a la fitxa del llibre' : 'Tornar a la prestatgeria' ?></span>
        </a>
    </div>

    <div class="mb-5 sm:mb-7">
        <p class="text-[11px] sm:text-xs uppercase tracking-[0.2em] text-forest-600 font-semibold mb-1">
            <?= $isEditing ? 'Edició de fitxa' : 'Nova entrada al diari' ?>
        </p>
        <h1 class="font-serif text-2xl sm:text-4xl font-semibold text-ink-900 break-words">
            <?= $isEditing ? 'Editar «' . e($book['title']) . '»' : 'Afegir un llibre nou' ?>
        </h1>
    </div>

    <!-- Cerca automàtica a Apple Books i Open Library -->
    <section class="bg-forest-50/70 border border-forest-200/80 rounded-2xl p-4 sm:p-6 mb-5 sm:mb-7">
        <div class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div>
                <h2 class="font-serif text-lg sm:text-xl font-semibold text-forest-700 flex items-center gap-2">
                    <svg class="w-5 h-5 text-forest-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    Autocompleta des del catàleg
                </h2>
                <p class="text-xs sm:text-sm text-ink-500 mt-0.5">
                    Cerca per títol, autor o ISBN a <strong>Apple Books</strong> i <strong>Open Library</strong>.
                </p>
            </div>

            <div class="grid grid-cols-3 sm:inline-flex items-center gap-1.5 shrink-0" role="group" aria-label="Font de cerca">
                <button type="button" data-search-source="all"
                        class="px-2.5 py-1.5 sm:py-1 rounded-lg text-xs font-medium border transition-colors bg-forest-600 text-paper-50 border-forest-600 text-center">
                    Tots
                </button>
                <button type="button" data-search-source="apple"
                        class="px-2.5 py-1.5 sm:py-1 rounded-lg text-xs font-medium border transition-colors bg-paper-50 text-ink-700 border-paper-300 hover:bg-paper-200 text-center">
                    Apple Books
                </button>
                <button type="button" data-search-source="openlibrary"
                        class="px-2.5 py-1.5 sm:py-1 rounded-lg text-xs font-medium border transition-colors bg-paper-50 text-ink-700 border-paper-300 hover:bg-paper-200 text-center">
                    Open Library
                </button>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <input type="text"
                   id="ol-search-input"
                   placeholder="Ex: La plaça del Diamant, Alas de sangre, ISBN..."
                   class="flex-1 min-w-0 px-3.5 sm:px-4 py-2.5 text-base sm:text-sm bg-paper-50 border border-forest-200 rounded-xl text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
            <button type="button"
                    id="ol-search-btn"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-forest-600 text-paper-50 text-sm font-medium hover:bg-forest-700 transition-colors shrink-0">
                <span>Cercar llibre</span>
            </button>
        </div>

        <p id="ol-search-status" class="hidden text-xs text-ink-500 mt-3"></p>
        <div id="ol-results" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 mt-4"></div>
    </section>

    <!-- Formulari principal -->
    <form id="book-form"
          data-mode="<?= $isEditing ? 'edit' : 'create' ?>"
          data-book-id="<?= $isEditing ? (int) $book['id'] : '' ?>"
          class="space-y-5 sm:space-y-6">

        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-7 shadow-sm">
            <h2 class="font-serif text-xl font-semibold text-ink-900 pb-3 border-b border-paper-200 mb-5">
                Dades del llibre
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-5 sm:gap-6">
                <!-- Columna de portada -->
                <div class="md:col-span-4 flex flex-col items-center">
                    <div class="w-36 sm:w-44 aspect-[2/3] rounded-xl bg-paper-200 border border-paper-300 overflow-hidden book-cover-frame relative shadow-sm flex items-center justify-center">
                        <img id="cover-preview-img"
                             src="<?= e($currentCover) ?>"
                             alt="Previsualització de la portada"
                             class="<?= $currentCover !== '' ? '' : 'hidden' ?> w-full h-full object-cover">
                        <div id="cover-preview-placeholder"
                             class="<?= $currentCover !== '' ? 'hidden' : '' ?> text-center px-4 text-ink-400">
                            <svg class="w-8 h-8 mx-auto mb-2 opacity-60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/>
                                <circle cx="9" cy="9" r="2"/>
                                <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                            </svg>
                            <span class="text-xs block">Sense portada</span>
                        </div>
                    </div>

                    <div class="w-full max-w-[220px] mt-3 space-y-2">
                        <label for="cover-file-input"
                               class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-paper-200 hover:bg-paper-300 text-ink-900 text-xs font-medium cursor-pointer transition-colors">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" x2="12" y1="3" y2="15"/>
                            </svg>
                            <span id="cover-upload-label">Pujar portada pròpia</span>
                        </label>
                        <input type="file" id="cover-file-input" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden">

                        <div>
                            <label for="cover_url" class="block text-[11px] text-ink-400 mb-1">O enganxa una URL d'imatge</label>
                            <input type="text"
                                   id="cover_url"
                                   name="cover_url"
                                   value="<?= e($currentCover) ?>"
                                   placeholder="https://..."
                                   class="w-full px-3 py-1.5 text-xs bg-paper-100 border border-paper-300 rounded-lg text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>

                        <button type="button"
                                id="cover-clear-btn"
                                class="<?= $currentCover !== '' ? '' : 'hidden' ?> w-full text-xs text-terracotta-600 hover:text-terracotta-700 font-medium py-1">
                            Treure portada
                        </button>
                    </div>
                </div>

                <!-- Columna de camps principals -->
                <div class="md:col-span-8 space-y-4">
                    <!-- Avís discret de possible duplicat (es mostra automàticament si coincideix ISBN o títol/autor) -->
                    <div id="duplicate-warning-banner"
                         class="hidden rounded-2xl border border-amber-200 bg-amber-50 p-3.5 sm:p-4 text-xs sm:text-sm text-amber-900 space-y-2"
                         role="status"
                         aria-live="polite">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-amberstar-500 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                                <path d="M12 9v4"/>
                                <path d="M12 17h.01"/>
                            </svg>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">Possible llibre duplicat detectat</p>
                                <p class="text-xs opacity-90 mt-0.5">Aquest títol o ISBN ja apareix a la teva biblioteca (pots continuar igualment si és una altra edició):</p>
                                <ul id="duplicate-warning-list" class="mt-2 space-y-1.5"></ul>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="title" class="block text-sm font-medium text-ink-700 mb-1">
                            Títol <span class="text-terracotta-600">*</span>
                        </label>
                        <input type="text"
                               id="title"
                               name="title"
                               required
                               value="<?= $isEditing ? e($book['title']) : '' ?>"
                               placeholder="Títol del llibre"
                               class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                    </div>

                    <div>
                        <label for="author" class="block text-sm font-medium text-ink-700 mb-1">
                            Autor / Autora <span class="text-terracotta-600">*</span>
                        </label>
                        <input type="text"
                               id="author"
                               name="author"
                               required
                               value="<?= $isEditing ? e($book['author']) : '' ?>"
                               placeholder="Nom de l'autor o autora"
                               class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                    </div>

                    <!-- Selector visual destacat d'estat de lectura -->
                    <div class="bg-paper-100/90 border border-paper-300 rounded-2xl p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-2 mb-2.5">
                            <span class="block text-sm font-semibold text-ink-900">
                                Estat de lectura <span class="text-terracotta-600">*</span>
                            </span>
                            <span class="text-[11px] text-ink-400">Tria en quin punt estàs</span>
                        </div>
                        <input type="hidden" id="status" name="status" value="<?= e($currentStatus) ?>">
                        <div id="form-status-group" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2" role="radiogroup" aria-label="Estat de lectura">
                            <?php foreach (BOOK_STATUSES as $key => $meta): ?>
                                <?php
                                $isSelected = ($currentStatus === $key);
                                $spanClass = ($key === 'DESITJAT') ? 'col-span-2 sm:col-span-1' : '';
                                ?>
                                <button type="button"
                                        data-status-option="<?= e($key) ?>"
                                        data-active-class="<?= e($meta['active_class']) ?>"
                                        data-inactive-class="<?= e($meta['inactive_class']) ?>"
                                        data-dot-class="<?= e($meta['dot_class']) ?>"
                                        data-span-class="<?= e($spanClass) ?>"
                                        aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
                                        class="inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border transition-all <?= e($spanClass) ?> <?= e($isSelected ? $meta['active_class'] : $meta['inactive_class']) ?>">
                                    <span data-status-dot class="w-2 h-2 rounded-full shrink-0 <?= e($isSelected ? 'bg-paper-50' : $meta['dot_class']) ?>"></span>
                                    <span><?= e($meta['label']) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label for="format" class="block text-sm font-medium text-ink-700 mb-1">Format</label>
                        <select id="format"
                                name="format"
                                class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                            <?php foreach (BOOK_FORMATS as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $currentFormat === $key ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Saga / Sèrie (opcional) -->
                    <div class="grid grid-cols-12 gap-3 sm:gap-4">
                        <div class="col-span-8 sm:col-span-9">
                            <label for="series_name" class="block text-sm font-medium text-ink-700 mb-1">
                                Saga / Sèrie <span class="text-xs font-normal text-ink-400">(opcional)</span>
                            </label>
                            <input type="text"
                                   id="series_name"
                                   name="series_name"
                                   list="used-series-list"
                                   value="<?= $isEditing && !empty($book['series_name']) ? e($book['series_name']) : '' ?>"
                                   placeholder="Ex: L'arxiu de les tempestes"
                                   class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                            <?php if (!empty($usedSeries)): ?>
                                <datalist id="used-series-list">
                                    <?php foreach ($usedSeries as $sName): ?>
                                        <option value="<?= e($sName) ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            <?php endif; ?>
                        </div>
                        <div class="col-span-4 sm:col-span-3">
                            <label for="series_number" class="block text-sm font-medium text-ink-700 mb-1">Volum #</label>
                            <input type="number"
                                   id="series_number"
                                   name="series_number"
                                   step="0.5"
                                   min="0.5"
                                   max="999"
                                   value="<?= $isEditing && isset($book['series_number']) && $book['series_number'] !== null ? e((string) $book['series_number']) : '' ?>"
                                   placeholder="Ex: 1"
                                   class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                        <div>
                            <label for="page_count" class="block text-sm font-medium text-ink-700 mb-1">Pàgines</label>
                            <input type="number"
                                   id="page_count"
                                   name="page_count"
                                   min="1"
                                   max="50000"
                                   value="<?= $isEditing && $book['page_count'] !== null ? (int) $book['page_count'] : '' ?>"
                                   placeholder="Ex: 320"
                                   class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>

                        <div>
                            <label for="chapter_count" class="block text-sm font-medium text-ink-700 mb-1">Capítols</label>
                            <input type="number"
                                   id="chapter_count"
                                   name="chapter_count"
                                   min="1"
                                   max="5000"
                                   value="<?= $isEditing && isset($book['chapter_count']) && $book['chapter_count'] !== null ? (int) $book['chapter_count'] : '' ?>"
                                   placeholder="Ex: 24"
                                   class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>

                        <div>
                            <label for="published_year" class="block text-sm font-medium text-ink-700 mb-1">Any</label>
                            <input type="number"
                                   id="published_year"
                                   name="published_year"
                                   min="1"
                                   max="2100"
                                   value="<?= $isEditing && $book['published_year'] !== null ? (int) $book['published_year'] : '' ?>"
                                   placeholder="Ex: 1962"
                                   class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>

                        <div>
                            <label for="isbn" class="block text-sm font-medium text-ink-700 mb-1">ISBN</label>
                            <input type="text"
                                   id="isbn"
                                   name="isbn"
                                   value="<?= $isEditing && $book['isbn'] !== null ? e($book['isbn']) : '' ?>"
                                   placeholder="Opcional"
                                   class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>
                    </div>

                    <?php
                    $currentPageVal = $isEditing && isset($book['current_page']) && $book['current_page'] !== null
                        ? (int) $book['current_page']
                        : null;
                    $showProgressInForm = ($currentStatus === 'LLEGINT' || $currentPageVal !== null);
                    ?>
                    <div id="form-progress-wrap"
                         class="<?= $showProgressInForm ? '' : 'hidden' ?> bg-forest-50/70 border border-forest-200 rounded-2xl p-3.5 sm:p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <label for="current_page" class="text-sm font-semibold text-forest-700">
                                Progrés de lectura (pàgina actual)
                            </label>
                            <span id="form-progress-preview" class="text-xs font-semibold text-forest-700">
                                <?php
                                if ($currentPageVal !== null && $isEditing && !empty($book['page_count'])) {
                                    $pct = min(100, (int) round(($currentPageVal / (int) $book['page_count']) * 100));
                                    echo $pct . '%';
                                }
                                ?>
                            </span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <input type="number"
                                   id="current_page"
                                   name="current_page"
                                   min="0"
                                   max="50000"
                                   value="<?= $currentPageVal !== null ? $currentPageVal : '' ?>"
                                   placeholder="Ex: 120"
                                   class="w-32 px-3.5 py-2 text-base sm:text-sm bg-paper-50 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                            <span class="text-xs text-ink-500">
                                Opcional · Es calcula automàticament el % respecte a les pàgines totals.
                            </span>
                        </div>
                    </div>

                    <!-- Inventari de casa (opcional) -->
                    <?php
                    $isOwnedChecked = ($isEditing && !empty($book['is_owned'])) || !empty($presetOwned);
                    ?>
                    <div class="bg-paper-100/90 border border-paper-300 rounded-2xl p-3.5 sm:p-4 space-y-3">
                        <label class="flex items-center justify-between gap-3 cursor-pointer">
                            <div>
                                <span class="block text-sm font-semibold text-ink-900">El tinc a casa (Biblioteca de casa)</span>
                                <span class="block text-[11px] text-ink-500">Apareixerà a la pàgina separada «A casa» per dur l'inventari i préstecs.</span>
                            </div>
                            <input type="checkbox"
                                   id="is_owned"
                                   name="is_owned"
                                   value="1"
                                   <?= $isOwnedChecked ? 'checked' : '' ?>
                                   class="w-5 h-5 rounded accent-forest-600 shrink-0 cursor-pointer">
                        </label>

                        <div id="form-owned-details" class="<?= $isOwnedChecked ? '' : 'hidden' ?> grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-paper-200">
                            <div>
                                <label for="shelf_location" class="block text-xs font-medium text-ink-700 mb-1">Ubicació / prestatge</label>
                                <input type="text"
                                       id="shelf_location"
                                       name="shelf_location"
                                       list="used-locations-list"
                                       value="<?= $isEditing && !empty($book['shelf_location']) ? e($book['shelf_location']) : '' ?>"
                                       placeholder="Ex: Menjador · Prestatge 2"
                                       class="w-full px-3 py-2 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                                <?php if (!empty($usedLocations)): ?>
                                    <datalist id="used-locations-list">
                                        <?php foreach ($usedLocations as $locName): ?>
                                            <option value="<?= e($locName) ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="lent_to" class="block text-xs font-medium text-ink-700 mb-1">Prestat a... (l'he deixat jo)</label>
                                <input type="text"
                                       id="lent_to"
                                       name="lent_to"
                                       value="<?= $isEditing && !empty($book['lent_to']) ? e($book['lent_to']) : '' ?>"
                                       placeholder="Ex: Laura (buit si és a casa)"
                                       class="w-full px-3 py-2 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                            </div>
                        </div>

                        <div id="form-borrowed-wrap" class="<?= $isOwnedChecked ? 'hidden' : '' ?> pt-2 border-t border-paper-200">
                            <label for="borrowed_from" class="block text-xs font-medium text-ink-700 mb-1">
                                Me l'han prestat (de...) <span class="font-normal text-ink-400">· opcional</span>
                            </label>
                            <input type="text"
                                   id="borrowed_from"
                                   name="borrowed_from"
                                   value="<?= $isEditing && !empty($book['borrowed_from']) ? e($book['borrowed_from']) : '' ?>"
                                   placeholder="Ex: Marta, Biblioteca municipal..."
                                   class="w-full px-3 py-2 text-base sm:text-xs bg-paper-50 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <label for="start_date" class="block text-sm font-medium text-ink-700">Data d'inici</label>
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" data-date-preset="0" data-date-target="start_date"
                                            class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                        Avui
                                    </button>
                                    <button type="button" data-date-preset="-1" data-date-target="start_date"
                                            class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                        Ahir
                                    </button>
                                    <button type="button" data-date-clear="start_date"
                                            class="<?= $isEditing && $book['start_date'] !== null ? '' : 'hidden' ?> px-1.5 py-0.5 rounded-md text-[11px] font-medium text-ink-400 hover:text-terracotta-600 transition-colors"
                                            title="Esborrar data">
                                        ×
                                    </button>
                                </div>
                            </div>
                            <input type="date"
                                   id="start_date"
                                   name="start_date"
                                   value="<?= $isEditing && $book['start_date'] !== null ? e($book['start_date']) : '' ?>"
                                   class="w-full min-w-0 px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>

                        <div class="min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <label for="end_date" class="block text-sm font-medium text-ink-700">Data de finalització</label>
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" data-date-preset="0" data-date-target="end_date"
                                            class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                        Avui
                                    </button>
                                    <button type="button" data-date-preset="-1" data-date-target="end_date"
                                            class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-paper-200 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                        Ahir
                                    </button>
                                    <button type="button" data-date-clear="end_date"
                                            class="<?= $isEditing && $book['end_date'] !== null ? '' : 'hidden' ?> px-1.5 py-0.5 rounded-md text-[11px] font-medium text-ink-400 hover:text-terracotta-600 transition-colors"
                                            title="Esborrar data">
                                        ×
                                    </button>
                                </div>
                            </div>
                            <input type="date"
                                   id="end_date"
                                   name="end_date"
                                   value="<?= $isEditing && $book['end_date'] !== null ? e($book['end_date']) : '' ?>"
                                   class="w-full min-w-0 px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">
                        </div>
                    </div>

                    <div>
                        <label for="genres" class="block text-sm font-medium text-ink-700 mb-1">
                            Gèneres / Etiquetes <span class="text-xs font-normal text-ink-400">(separats per comes)</span>
                        </label>
                        <input type="text"
                               id="genres"
                               name="genres"
                               value="<?= e($currentGenres) ?>"
                               placeholder="Ex: Novel·la, Històrica, Clàssic"
                               class="w-full px-3.5 py-2.5 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600">

                        <!-- Gèneres suggerits automàticament pel llibre cercat -->
                        <div id="book-detected-genres" class="hidden mt-2 flex flex-wrap items-center gap-1.5"></div>

                        <!-- Gèneres propis ja utilitzats en altres llibres -->
                        <?php if (!empty($customUsedGenres)): ?>
                            <div class="mt-2.5">
                                <span class="block text-[11px] text-ink-400 mb-1">Els teus gèneres creats:</span>
                                <div class="flex flex-wrap gap-1.5" id="custom-genre-suggestions">
                                    <?php foreach ($customUsedGenres as $genre): ?>
                                        <button type="button"
                                                data-genre-chip="<?= e($genre) ?>"
                                                class="text-xs px-2.5 py-1 rounded-full bg-forest-50 border border-forest-200 hover:bg-forest-100 text-forest-700 font-medium transition-colors">
                                            + <?= e($genre) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Gèneres suggerits habituals -->
                        <div class="flex flex-wrap gap-1.5 mt-2" id="genre-suggestions">
                            <?php foreach (SUGGESTED_GENRES as $genre): ?>
                                <button type="button"
                                        data-genre-chip="<?= e($genre) ?>"
                                        class="text-xs px-2.5 py-1 rounded-full bg-paper-200/80 hover:bg-forest-100 hover:text-forest-700 text-ink-700 transition-colors">
                                    + <?= e($genre) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">
                            Puntuació <span class="text-xs font-normal text-ink-400">(clica la meitat esquerra per a mitja estrella)</span>
                        </label>
                        <input type="hidden" id="rating" name="rating" value="<?= $currentRating !== null ? e((string) $currentRating) : '' ?>">
                        <div class="flex flex-wrap items-center gap-3">
                            <div id="star-picker" class="inline-flex items-center gap-1" data-initial-rating="<?= $currentRating !== null ? e((string) $currentRating) : '' ?>"></div>
                            <span id="rating-label" class="text-sm font-medium text-ink-700">
                                <?= $currentRating !== null ? e(formatRating($currentRating)) . ' / 5 estrelles' : 'Sense puntuació' ?>
                            </span>
                            <button type="button"
                                    id="rating-clear-btn"
                                    class="<?= $currentRating !== null ? '' : 'hidden' ?> text-xs text-ink-400 hover:text-terracotta-600 underline underline-offset-2">
                                Esborrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-paper-50 border border-paper-300/90 rounded-2xl p-4 sm:p-7 shadow-sm space-y-5">
            <h2 class="font-serif text-xl font-semibold text-ink-900 pb-3 border-b border-paper-200">
                Pàgines del diari
            </h2>

            <div>
                <label for="review" class="block text-sm font-medium text-ink-700 mb-1">
                    Ressenya / Opinions personals
                </label>
                <textarea id="review"
                          name="review"
                          rows="5"
                          placeholder="Què t'ha semblat la història, els personatges, l'estil de l'autor...?"
                          class="w-full px-3.5 sm:px-4 py-3 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 leading-relaxed focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600"><?= $isEditing ? e($book['review']) : '' ?></textarea>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-ink-700 mb-1">
                    Sensacions / Notes lliures
                </label>
                <textarea id="notes"
                          name="notes"
                          rows="4"
                          placeholder="On l'has llegit, records associats, teories, recomanacions..."
                          class="w-full px-3.5 sm:px-4 py-3 text-base sm:text-sm bg-paper-100 border border-paper-300 rounded-xl text-ink-900 leading-relaxed focus:outline-none focus:ring-2 focus:ring-forest-600/30 focus:border-forest-600"><?= $isEditing ? e($book['notes']) : '' ?></textarea>
            </div>

            <?php if (!$isEditing): ?>
                <div class="pt-2 border-t border-paper-200">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-ink-700">
                            Cites preferides <span class="text-xs font-normal text-ink-400">(opcional — en podràs afegir més després)</span>
                        </label>
                        <button type="button"
                                id="add-initial-quote-btn"
                                class="text-xs font-medium text-forest-700 hover:text-forest-600 inline-flex items-center gap-1">
                            <span>+ Afegir cita</span>
                        </button>
                    </div>
                    <div id="initial-quotes-list" class="space-y-2.5"></div>
                </div>
            <?php endif; ?>
        </section>

        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 sm:gap-3 pt-1">
            <a href="<?= e($backUrl) ?>"
               class="px-5 py-3 sm:py-2.5 rounded-xl border border-paper-300 bg-paper-50 text-ink-700 text-sm font-medium text-center hover:bg-paper-200 transition-colors">
                Cancel·lar
            </a>
            <button type="submit"
                    id="submit-book-btn"
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 sm:py-2.5 rounded-xl bg-forest-600 text-paper-50 text-sm font-medium hover:bg-forest-700 shadow-sm transition-colors">
                <span><?= $isEditing ? 'Guardar canvis' : 'Guardar al diari' ?></span>
            </button>
        </div>
    </form>
</div>
