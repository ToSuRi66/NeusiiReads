<?php
/**
 * Controlador REST JSON per a l'API de llibres (`/api/books`).
 *
 * Rutes:
 * - GET    /api/books                -> index()
 * - GET    /api/books/{id}           -> show($id)
 * - POST   /api/books                -> store()
 * - PUT    /api/books/{id}           -> update($id)
 * - PATCH  /api/books/{id}           -> patch($id)
 * - DELETE /api/books/{id}           -> destroy($id)          (mou a la Paperera)
 * - POST   /api/books/{id}/restore   -> restore($id)          (recupera de la Paperera)
 * - DELETE /api/books/{id}/permanent -> destroyPermanent($id) (eliminació definitiva)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Book;
use App\Models\Quote;
use InvalidArgumentException;
use Throwable;

final class ApiBookController extends Controller
{
    private Book $bookModel;
    private Quote $quoteModel;

    public function __construct()
    {
        $this->bookModel = new Book();
        $this->quoteModel = new Quote();
    }

    public function index(): void
    {
        $books = $this->bookModel->all();
        $stats = $this->bookModel->computeStats($books);

        $this->json([
            'books' => $books,
            'stats' => $stats,
        ]);
    }

    public function show(string $id): void
    {
        $bookId = $this->parseId($id);
        $book = $this->bookModel->find($bookId);

        if ($book === null) {
            $this->json(['error' => 'No s’ha trobat cap llibre amb aquest identificador.'], 404);
        }

        $book['quotes'] = $this->quoteModel->findByBookId($bookId);
        $this->json(['book' => $book]);
    }

    public function store(): void
    {
        try {
            $input = $this->readJsonBody();
            $created = $this->bookModel->create($input);

            $this->json([
                'message' => 'Llibre afegit correctament al diari.',
                'book'    => $created,
            ], 201);
        } catch (InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error en guardar llibre: ' . $e->getMessage());
            $this->json(['error' => 'S’ha produït un error intern en guardar el llibre.'], 500);
        }
    }

    public function update(string $id): void
    {
        $this->saveUpdate($id, false);
    }

    public function patch(string $id): void
    {
        $this->saveUpdate($id, true);
    }

    /**
     * DELETE /api/books/{id} -> Mou el llibre a la Paperera (recuperable).
     */
    public function destroy(string $id): void
    {
        $bookId = $this->parseId($id);
        $trashed = $this->bookModel->softDelete($bookId);

        if (!$trashed) {
            $this->json(['error' => 'El llibre indicat no existeix.'], 404);
        }

        $this->json(['message' => 'Llibre mogut a la paperera. El pots recuperar quan vulguis des de Còpies.']);
    }

    /**
     * POST /api/books/{id}/restore -> Restaura un llibre eliminat de la Paperera.
     */
    public function restore(string $id): void
    {
        $bookId = $this->parseId($id);
        $restored = $this->bookModel->restore($bookId);

        if (!$restored) {
            $this->json(['error' => 'No s’ha trobat aquest llibre a la paperera.'], 404);
        }

        $this->json(['message' => 'Llibre restaurat correctament a la prestatgeria!']);
    }

    /**
     * DELETE /api/books/{id}/permanent -> Elimina definitivament un llibre de la Paperera.
     */
    public function destroyPermanent(string $id): void
    {
        $bookId = $this->parseId($id);
        $deleted = $this->bookModel->forceDelete($bookId);

        if (!$deleted) {
            $this->json(['error' => 'El llibre indicat no existeix.'], 404);
        }

        $this->json(['message' => 'Llibre eliminat definitivament.']);
    }

    /**
     * POST /api/books/bulk-owned -> Marca en bloc diversos llibres com a "A casa".
     */
    public function bulkOwned(): void
    {
        try {
            $input = $this->readJsonBody();
            $rawIds = $input['ids'] ?? [];
            if (!is_array($rawIds) || empty($rawIds)) {
                $this->json(['error' => 'Selecciona almenys un llibre per afegir a casa.'], 422);
            }

            $shelfLocation = isset($input['shelf_location']) ? (string) $input['shelf_location'] : null;
            $updatedCount = $this->bookModel->markOwnedBulk($rawIds, $shelfLocation);

            $message = $updatedCount === 1
                ? 'S’ha afegit 1 llibre a la biblioteca de casa!'
                : "S’han afegit {$updatedCount} llibres a la biblioteca de casa!";

            $this->json([
                'message'       => $message,
                'updated_count' => $updatedCount,
            ]);
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error en bulk-owned: ' . $e->getMessage());
            $this->json(['error' => 'No s’han pogut afegir els llibres seleccionats.'], 500);
        }
    }

    /**
     * GET /api/books/duplicates -> Detecta possibles duplicats per ISBN o títol/autor.
     */
    public function duplicates(): void
    {
        $isbn = isset($_GET['isbn']) ? (string) $_GET['isbn'] : null;
        $title = isset($_GET['title']) ? (string) $_GET['title'] : null;
        $author = isset($_GET['author']) ? (string) $_GET['author'] : null;
        $excludeRaw = isset($_GET['exclude_id']) ? trim((string) $_GET['exclude_id']) : '';
        $excludeId = ($excludeRaw !== '' && ctype_digit($excludeRaw)) ? (int) $excludeRaw : null;

        $matches = $this->bookModel->findPossibleDuplicates($isbn, $title, $author, $excludeId);
        $this->json(['duplicates' => $matches]);
    }

    /**
     * GET /api/search?q=... -> Cerca global ràpida (llibres, sagues, cites i ubicacions de casa).
     */
    public function globalSearch(): void
    {
        $q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        $results = $this->bookModel->globalSearch($q);
        $this->json([
            'query'   => $q,
            'results' => $results,
        ]);
    }

    /**
     * GET /api/books/roulette -> Retorna candidats per a la ruleta "Què llegeixo ara?".
     */
    public function roulette(): void
    {
        $data = $this->bookModel->findRouletteCandidates([
            'pool'   => isset($_GET['pool']) ? (string) $_GET['pool'] : 'to_read',
            'genre'  => isset($_GET['genre']) ? (string) $_GET['genre'] : '',
            'length' => isset($_GET['length']) ? (string) $_GET['length'] : '',
        ]);

        $this->json($data);
    }

    private function saveUpdate(string $id, bool $partial): void
    {
        try {
            $bookId = $this->parseId($id);
            $input = $this->readJsonBody();
            $updated = $this->bookModel->update($bookId, $input, $partial);

            if ($updated === null) {
                $this->json(['error' => 'El llibre indicat no existeix.'], 404);
            }

            $this->json([
                'message' => 'Canvis guardats correctament.',
                'book'    => $updated,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error en actualitzar llibre: ' . $e->getMessage());
            $this->json(['error' => 'S’ha produït un error intern en actualitzar el llibre.'], 500);
        }
    }

    private function parseId(string $id): int
    {
        if (!ctype_digit($id)) {
            $this->json(['error' => 'Identificador de llibre no vàlid.'], 400);
        }

        return (int) $id;
    }
}
