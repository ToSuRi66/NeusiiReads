<?php
/**
 * Controlador REST JSON per a les cites preferides d'un llibre.
 *
 * Rutes:
 * - GET    /api/books/{id}/quotes -> index($id)
 * - POST   /api/books/{id}/quotes -> store($id)
 * - DELETE /api/quotes/{id}       -> destroy($id)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Book;
use App\Models\Quote;
use InvalidArgumentException;
use Throwable;

final class ApiQuoteController extends Controller
{
    private Book $bookModel;
    private Quote $quoteModel;

    public function __construct()
    {
        $this->bookModel = new Book();
        $this->quoteModel = new Quote();
    }

    /**
     * GET /api/books/{id}/quotes -> Llista les cites d'un llibre.
     */
    public function index(string $id): void
    {
        $bookId = $this->parseId($id);
        if ($this->bookModel->find($bookId) === null) {
            $this->json(['error' => 'No s’ha trobat el llibre indicat.'], 404);
        }

        $quotes = $this->quoteModel->findByBookId($bookId);
        $this->json(['quotes' => $quotes]);
    }

    /**
     * POST /api/books/{id}/quotes -> Afegeix una cita preferida al llibre.
     */
    public function store(string $id): void
    {
        try {
            $bookId = $this->parseId($id);
            if ($this->bookModel->find($bookId) === null) {
                $this->json(['error' => 'No s’ha trobat el llibre indicat.'], 404);
            }

            $input = $this->readJsonBody();
            $quote = $this->quoteModel->create(
                $bookId,
                (string) ($input['text'] ?? ''),
                $input['page'] ?? null
            );

            $this->json([
                'message' => 'Cita afegida correctament.',
                'quote'   => $quote,
            ], 201);
        } catch (InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error en guardar cita: ' . $e->getMessage());
            $this->json(['error' => 'S’ha produït un error intern en guardar la cita.'], 500);
        }
    }

    /**
     * GET /api/quotes/random -> Retorna una cita aleatòria (evitant opcionalment `?exclude={id}`).
     */
    public function random(): void
    {
        $excludeRaw = isset($_GET['exclude']) ? trim((string) $_GET['exclude']) : '';
        $excludeId = ($excludeRaw !== '' && ctype_digit($excludeRaw)) ? (int) $excludeRaw : null;

        $quote = $this->quoteModel->findRandomWithBook($excludeId);
        $this->json([
            'quote'       => $quote,
            'total_count' => $this->quoteModel->countActive(),
        ]);
    }

    /**
     * PUT /api/quotes/{id} -> Edita el text o la pàgina d'una cita existent.
     */
    public function update(string $id): void
    {
        try {
            $quoteId = $this->parseId($id);
            $input = $this->readJsonBody();

            $updated = $this->quoteModel->update(
                $quoteId,
                (string) ($input['text'] ?? ''),
                $input['page'] ?? null
            );

            if ($updated === null) {
                $this->json(['error' => 'No s’ha trobat cap cita amb aquest identificador.'], 404);
            }

            $this->json([
                'message' => 'Cita actualitzada correctament.',
                'quote'   => $updated,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error en actualitzar cita: ' . $e->getMessage());
            $this->json(['error' => 'S’ha produït un error intern en actualitzar la cita.'], 500);
        }
    }

    /**
     * DELETE /api/quotes/{id} -> Elimina una cita concreta.
     */
    public function destroy(string $id): void
    {
        $quoteId = $this->parseId($id);
        $existing = $this->quoteModel->find($quoteId);
        if ($existing === null) {
            $this->json(['error' => 'No s’ha trobat cap cita amb aquest identificador.'], 404);
        }

        $this->quoteModel->delete($quoteId);
        $this->bookModel->touch((int) $existing['book_id']);

        $this->json(['message' => 'Cita eliminada correctament.']);
    }

    private function parseId(string $id): int
    {
        if (!ctype_digit($id)) {
            $this->json(['error' => 'Identificador no vàlid.'], 400);
        }

        return (int) $id;
    }
}
