<?php
/**
 * Controlador REST JSON de cerca externa de llibres (`GET /api/books/search`).
 *
 * Consulta en paral·lel dues fonts públiques gratuïtes (sense clau d'API):
 * - Apple Books (`itunes.apple.com`, catàleg `ES`): excel·lent cobertura d'edicions en català/castellà i portades d'alta resolució.
 * - Open Library (`openlibrary.org`): catàleg obert internacional amb recompte de pàgines i ISBNs.
 *
 * Combina i deduplica resultats (enriquint els d'Apple Books amb pàgines/ISBN d'Open Library quan coincideixen).
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class ApiBookSearchController extends Controller
{
    private const REQUEST_TIMEOUT = 6;
    private const MAX_RESULTS = 8;

    /**
     * GET /api/books/search?q=<text>&source=all|apple|openlibrary
     */
    public function search(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($query, 'UTF-8') < 2) {
            $this->json(['error' => 'Escriu almenys 2 caràcters per cercar un llibre.'], 400);
        }

        $source = strtolower(trim((string) ($_GET['source'] ?? 'all')));
        if (!in_array($source, ['all', 'apple', 'openlibrary'], true)) {
            $source = 'all';
        }

        $cleanedIsbn = preg_replace('/[-\s]/', '', $query) ?? '';
        $isIsbn = (bool) preg_match('/^(97[89])?\d{9}[\dXx]$/', $cleanedIsbn);

        $requests = [];
        if ($source === 'all' || $source === 'apple') {
            $requests['apple'] = $isIsbn
                ? 'https://itunes.apple.com/lookup?isbn=' . rawurlencode($cleanedIsbn) . '&country=ES'
                : 'https://itunes.apple.com/search?term=' . rawurlencode($query) . '&media=ebook&country=ES&limit=6';
        }

        if ($source === 'all' || $source === 'openlibrary') {
            $fields = 'key,title,author_name,first_publish_year,number_of_pages_median,cover_i,isbn,subject';
            $param = $isIsbn
                ? 'isbn=' . rawurlencode($cleanedIsbn)
                : 'q=' . rawurlencode($query);
            $requests['openlibrary'] = 'https://openlibrary.org/search.json?' . $param . '&limit=6&fields=' . $fields;
        }

        $responses = $this->fetchParallel($requests);

        $appleBooks = [];
        $openLibraryBooks = [];
        $sourcesStatus = [];

        if (isset($requests['apple'])) {
            $rawApple = $responses['apple'] ?? null;
            if ($rawApple !== null) {
                $appleBooks = $this->parseAppleBooks($rawApple, $isIsbn ? $cleanedIsbn : null);
                $sourcesStatus['apple'] = 'ok';
            } else {
                $sourcesStatus['apple'] = 'error';
            }

            // Si era un ISBN i lookup no ha trobat res, fem un fallback ràpid a search
            if ($isIsbn && empty($appleBooks)) {
                $fallbackMap = $this->fetchParallel([
                    'apple_fallback' => 'https://itunes.apple.com/search?term=' . rawurlencode($cleanedIsbn) . '&media=ebook&country=ES&limit=4',
                ]);
                if (($fallbackMap['apple_fallback'] ?? null) !== null) {
                    $appleBooks = $this->parseAppleBooks($fallbackMap['apple_fallback'], $cleanedIsbn);
                }
            }
        }

        if (isset($requests['openlibrary'])) {
            $rawOl = $responses['openlibrary'] ?? null;
            if ($rawOl !== null) {
                $openLibraryBooks = $this->parseOpenLibrary($rawOl);
                $sourcesStatus['openlibrary'] = 'ok';
            } else {
                $sourcesStatus['openlibrary'] = 'error';
            }
        }

        $merged = $this->mergeAndDeduplicate($appleBooks, $openLibraryBooks, $source === 'all');

        $this->json([
            'results' => array_slice($merged, 0, self::MAX_RESULTS),
            'sources' => $sourcesStatus,
        ]);
    }

    /**
     * Executa múltiples peticions HTTP GET en paral·lel mitjançant `curl_multi` (o fallback `file_get_contents`).
     *
     * @param array<string, string> $urls
     * @return array<string, string|null>
     */
    private function fetchParallel(array $urls): array
    {
        if (empty($urls)) {
            return [];
        }

        if (!function_exists('curl_multi_init')) {
            $results = [];
            $ctx = stream_context_create([
                'http' => [
                    'method'  => 'GET',
                    'timeout' => self::REQUEST_TIMEOUT,
                    'header'  => "User-Agent: NeusiiReads/1.1\r\nAccept: application/json\r\n",
                ],
            ]);
            foreach ($urls as $key => $url) {
                $body = @file_get_contents($url, false, $ctx);
                $results[$key] = is_string($body) ? $body : null;
            }
            return $results;
        }

        $mh = curl_multi_init();
        $handles = [];

        foreach ($urls as $key => $url) {
            $ch = curl_init($url);
            if ($ch === false) {
                continue;
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_TIMEOUT        => self::REQUEST_TIMEOUT,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_USERAGENT      => 'NeusiiReads/1.1 (Personal Reading Journal)',
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$key] = $ch;
        }

        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.5);
            }
        } while ($active && $status === CURLM_OK);

        $results = [];
        foreach ($handles as $key => $ch) {
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $body = curl_multi_getcontent($ch);
            $results[$key] = ($httpCode >= 200 && $httpCode < 300 && is_string($body)) ? $body : null;
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);
        return $results;
    }

    /**
     * Normalitza la resposta JSON d'Apple Books (`itunes.apple.com`).
     *
     * @return array<int, array<string, mixed>>
     */
    private function parseAppleBooks(string $rawJson, ?string $searchedIsbn = null): array
    {
        $data = json_decode($rawJson, true);
        if (!is_array($data) || !isset($data['results']) || !is_array($data['results'])) {
            return [];
        }

        $items = [];
        foreach ($data['results'] as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['trackName'] ?? $entry['collectionName'] ?? ''));
            if ($title === '') {
                continue;
            }

            $author = trim((string) ($entry['artistName'] ?? ''));
            $releaseDate = (string) ($entry['releaseDate'] ?? '');
            $year = preg_match('/^(\d{4})/', $releaseDate, $ym) ? (int) $ym[1] : null;

            $artwork = trim((string) ($entry['artworkUrl100'] ?? $entry['artworkUrl60'] ?? ''));
            $coverSmall = '';
            $coverLarge = '';
            if ($artwork !== '') {
                $coverSmall = preg_replace('/\/\d+x\d+bb\.(jpg|png|webp)$/i', '/200x200bb.$1', $artwork) ?? $artwork;
                $coverLarge = preg_replace('/\/\d+x\d+bb\.(jpg|png|webp)$/i', '/600x600bb.$1', $artwork) ?? $artwork;
            }

            // Moltes portades d'Apple Books contenen l'ISBN-13 dins la URL del fitxer
            $isbn = $searchedIsbn;
            if ($isbn === null && $artwork !== '' && preg_match('/\/(97[89]\d{10})\.(jpg|png|webp)/i', $artwork, $im)) {
                $isbn = $im[1];
            }

            $rawGenres = isset($entry['genres']) && is_array($entry['genres'])
                ? array_map('strval', $entry['genres'])
                : [];

            $items[] = [
                'title'        => $title,
                'author'       => $author !== '' ? $author : 'Autor desconegut',
                'year'         => $year,
                'pages'        => null,
                'isbn'         => $isbn ?? '',
                'genres'       => $this->mapRawGenresToCatalan($rawGenres),
                'cover_small'  => $coverSmall,
                'cover_large'  => $coverLarge,
                'source'       => 'apple',
                'source_label' => 'Apple Books',
            ];
        }

        return $items;
    }

    /**
     * Normalitza la resposta JSON d'Open Library (`openlibrary.org`).
     *
     * @return array<int, array<string, mixed>>
     */
    private function parseOpenLibrary(string $rawJson): array
    {
        $data = json_decode($rawJson, true);
        if (!is_array($data) || !isset($data['docs']) || !is_array($data['docs'])) {
            return [];
        }

        $items = [];
        foreach ($data['docs'] as $doc) {
            if (!is_array($doc)) {
                continue;
            }

            $title = trim((string) ($doc['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $author = 'Autor desconegut';
            if (isset($doc['author_name']) && is_array($doc['author_name']) && !empty($doc['author_name'])) {
                $author = implode(', ', array_slice(array_map('strval', $doc['author_name']), 0, 2));
            }

            $year = isset($doc['first_publish_year']) && is_numeric($doc['first_publish_year'])
                ? (int) $doc['first_publish_year']
                : null;

            $pages = isset($doc['number_of_pages_median']) && is_numeric($doc['number_of_pages_median'])
                ? (int) $doc['number_of_pages_median']
                : null;

            $isbn = '';
            if (isset($doc['isbn']) && is_array($doc['isbn']) && !empty($doc['isbn'])) {
                // Preferim ISBN-13 si n'hi ha
                foreach ($doc['isbn'] as $candidate) {
                    $c = (string) $candidate;
                    if (preg_match('/^97[89]\d{10}$/', $c)) {
                        $isbn = $c;
                        break;
                    }
                }
                if ($isbn === '') {
                    $isbn = (string) $doc['isbn'][0];
                }
            }

            $coverId = isset($doc['cover_i']) && is_numeric($doc['cover_i']) ? (int) $doc['cover_i'] : null;
            $coverSmall = $coverId !== null
                ? "https://covers.openlibrary.org/b/id/{$coverId}-M.jpg"
                : ($isbn !== '' ? 'https://covers.openlibrary.org/b/isbn/' . rawurlencode($isbn) . '-M.jpg?default=false' : '');
            $coverLarge = $coverId !== null
                ? "https://covers.openlibrary.org/b/id/{$coverId}-L.jpg"
                : ($isbn !== '' ? 'https://covers.openlibrary.org/b/isbn/' . rawurlencode($isbn) . '-L.jpg?default=false' : '');

            $rawSubjects = isset($doc['subject']) && is_array($doc['subject'])
                ? array_slice(array_map('strval', $doc['subject']), 0, 12)
                : [];

            $items[] = [
                'title'        => $title,
                'author'       => $author,
                'year'         => $year,
                'pages'        => $pages,
                'isbn'         => $isbn,
                'genres'       => $this->mapRawGenresToCatalan($rawSubjects),
                'cover_small'  => $coverSmall,
                'cover_large'  => $coverLarge,
                'source'       => 'openlibrary',
                'source_label' => 'Open Library',
            ];
        }

        return $items;
    }

    /**
     * Combina Apple Books i Open Library deduplicant coincidències i enriquint pàgines/ISBN.
     * En mode `all`, equilibra els resultats perquè apareguin les millors coincidències d'ambdues fonts.
     *
     * @param array<int, array<string, mixed>> $appleBooks
     * @param array<int, array<string, mixed>> $openLibraryBooks
     * @return array<int, array<string, mixed>>
     */
    private function mergeAndDeduplicate(array $appleBooks, array $openLibraryBooks, bool $balanceSources = true): array
    {
        $appleUnique = [];
        $indexByKey = [];

        foreach ($appleBooks as $item) {
            $key = $this->makeDedupKey((string) $item['title'], (string) $item['author'], (string) $item['isbn']);
            $titleAuthorKey = $this->makeDedupKey((string) $item['title'], (string) $item['author'], '');
            if (isset($indexByKey[$key]) || isset($indexByKey[$titleAuthorKey])) {
                continue;
            }
            $idx = count($appleUnique);
            $indexByKey[$key] = $idx;
            $indexByKey[$titleAuthorKey] = $idx;
            $appleUnique[] = $item;
        }

        $olUnique = [];
        $olSeen = [];

        foreach ($openLibraryBooks as $olItem) {
            $key = $this->makeDedupKey((string) $olItem['title'], (string) $olItem['author'], (string) $olItem['isbn']);
            $titleAuthorKey = $this->makeDedupKey((string) $olItem['title'], (string) $olItem['author'], '');

            $matchIdx = $indexByKey[$key] ?? $indexByKey[$titleAuthorKey] ?? null;

            if ($matchIdx !== null) {
                // Enriquim el resultat d'Apple Books amb les pàgines o ISBN d'Open Library si li faltaven
                if ($appleUnique[$matchIdx]['pages'] === null && $olItem['pages'] !== null) {
                    $appleUnique[$matchIdx]['pages'] = $olItem['pages'];
                }
                if ($appleUnique[$matchIdx]['isbn'] === '' && $olItem['isbn'] !== '') {
                    $appleUnique[$matchIdx]['isbn'] = $olItem['isbn'];
                }
                if ($appleUnique[$matchIdx]['year'] === null && $olItem['year'] !== null) {
                    $appleUnique[$matchIdx]['year'] = $olItem['year'];
                }
                if ($appleUnique[$matchIdx]['cover_large'] === '' && $olItem['cover_large'] !== '') {
                    $appleUnique[$matchIdx]['cover_small'] = $olItem['cover_small'];
                    $appleUnique[$matchIdx]['cover_large'] = $olItem['cover_large'];
                }
                if (empty($appleUnique[$matchIdx]['genres']) && !empty($olItem['genres'])) {
                    $appleUnique[$matchIdx]['genres'] = $olItem['genres'];
                }
                continue;
            }

            if (isset($olSeen[$key]) || isset($olSeen[$titleAuthorKey])) {
                continue;
            }
            $olSeen[$key] = true;
            $olSeen[$titleAuthorKey] = true;
            $olUnique[] = $olItem;
        }

        if (!$balanceSources || empty($olUnique) || empty($appleUnique)) {
            return array_merge($appleUnique, $olUnique);
        }

        // Prioritzem els 2 primers d'Apple Books (molt forts en català/castellà) i després alternem amb Open Library
        $result = [];
        $a = 0;
        $o = 0;
        while ($a < 2 && $a < count($appleUnique)) {
            $result[] = $appleUnique[$a++];
        }
        while ($a < count($appleUnique) || $o < count($olUnique)) {
            if ($o < count($olUnique)) {
                $result[] = $olUnique[$o++];
            }
            if ($a < count($appleUnique)) {
                $result[] = $appleUnique[$a++];
            }
        }

        return $result;
    }

    private function makeDedupKey(string $title, string $author, string $isbn): string
    {
        if ($isbn !== '' && preg_match('/^(97[89])?\d{9}[\dXx]$/', $isbn)) {
            return 'isbn:' . strtolower($isbn);
        }

        // Eliminem subtítols entre parèntesis (ex: "(Edición española)") per detectar millor duplicats
        $cleanTitle = preg_replace('/\s*\([^)]*\)\s*/u', ' ', $title) ?? $title;
        $normTitle = $this->normalizeKeyPart($cleanTitle);
        $normAuthor = $this->normalizeKeyPart($author);

        return 'ta:' . $normTitle . '|' . $normAuthor;
    }

    private function normalizeKeyPart(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $lower);
        $base = is_string($ascii) && $ascii !== '' ? $ascii : $lower;
        return preg_replace('/[^a-z0-9]+/', '', $base) ?? '';
    }

    /**
     * Tradueix i normalitza categories crues (Apple Books en castellà/anglès o matèries d'Open Library)
     * cap a gèneres nets en català (màxim 3 suggeriments precisos per llibre).
     *
     * @param array<int, string> $rawGenres
     * @return array<int, string>
     */
    private function mapRawGenresToCatalan(array $rawGenres): array
    {
        if (empty($rawGenres)) {
            return [];
        }

        $matched = [];
        $hasGenericFiction = false;

        $rules = [
            'Fantasia'       => ['fantasía', 'fantasia', 'fantasy', 'épica', 'dragones', 'magia', 'paranormal', 'romantasy'],
            'Romàntica'      => ['romántica', 'romantica', 'romántico', 'romantico', 'romance', 'romantasy', 'erótica', 'erotica'],
            'Thriller'       => ['thriller', 'suspense', 'misterio', 'mystery', 'policíaca', 'policiaca', 'policial', 'crimen', 'crime', 'novela negra', 'intriga', 'espionaje', 'detective'],
            'Terror'         => ['terror', 'horror', 'gótica', 'gotica', 'miedo'],
            'Històrica'      => ['histórica', 'historica', 'historical', 'historia', 'history'],
            'Juvenil'        => ['juvenil', 'young adult', 'para jóvenes', 'para jovenes', 'adolescentes', 'teen'],
            'Clàssic'        => ['clásicos', 'clasicos', 'clásico', 'clasico', 'clàssic', 'classics'],
            'Poesia'         => ['poesía', 'poesia', 'poetry', 'poemas'],
            'Còmic'          => ['cómic', 'comic', 'comics', 'manga', 'novela gráfica', 'novela grafica', 'graphic novel'],
            'Biografia'      => ['biografía', 'biografia', 'biografías', 'biography', 'memorias', 'memoir', 'autobiografía', 'autobiografia'],
            'Assaig'         => ['ensayo', 'essays', 'filosofía', 'filosofia', 'philosophy', 'psicología', 'psicologia', 'psychology', 'autoayuda', 'self-help', 'divulgación', 'no ficción', 'nonfiction', 'non-fiction', 'economía', 'economia', 'negocios', 'política', 'politica'],
        ];

        $sciFiKeywords = ['ciencia ficción', 'ciencia ficcion', 'science fiction', 'sci-fi', 'distopía', 'distopia', 'dystopia', 'cyberpunk', 'ciberpunk', 'space opera'];
        $literaryKeywords = ['ficción literaria', 'ficcion literaria', 'literary fiction', 'ficción contemporánea', 'ficcion contemporanea', 'contemporánea', 'contemporanea', 'novela', 'novel'];
        $genericFictionKeywords = ['ficción y literatura', 'ficcion y literatura', 'fiction & literature', 'fiction'];

        foreach ($rawGenres as $raw) {
            $norm = mb_strtolower(trim($raw), 'UTF-8');
            if ($norm === '' || $norm === 'libros' || $norm === 'books' || $norm === 'ebooks') {
                continue;
            }

            // Ignorem la categoria paraigua "Ciencia ficción y fantasía" per no etiquetar fantasia com a ciència-ficció
            $isUmbrellaSciFiFantasy = str_contains($norm, 'ciencia ficción y fantasía')
                || str_contains($norm, 'ciencia ficcion y fantasia')
                || str_contains($norm, 'science fiction & fantasy')
                || str_contains($norm, 'science fiction and fantasy');

            if (!$isUmbrellaSciFiFantasy) {
                foreach ($sciFiKeywords as $kw) {
                    if (str_contains($norm, $kw)) {
                        $matched['Ciència-ficció'] = true;
                        break;
                    }
                }
            }

            foreach ($rules as $catalanGenre => $keywords) {
                foreach ($keywords as $kw) {
                    if ($isUmbrellaSciFiFantasy && $catalanGenre === 'Fantasia') {
                        continue;
                    }
                    if (str_contains($norm, $kw)) {
                        $matched[$catalanGenre] = true;
                        break;
                    }
                }
            }

            foreach ($literaryKeywords as $kw) {
                if (str_contains($norm, $kw) && !str_contains($norm, 'gráfica') && !str_contains($norm, 'grafica') && !str_contains($norm, 'negra')) {
                    $matched['Novel·la'] = true;
                    break;
                }
            }

            foreach ($genericFictionKeywords as $kw) {
                if ($norm === $kw) {
                    $hasGenericFiction = true;
                    break;
                }
            }
        }

        if (empty($matched) && $hasGenericFiction) {
            $matched['Novel·la'] = true;
        }

        return array_slice(array_keys($matched), 0, 3);
    }
}
