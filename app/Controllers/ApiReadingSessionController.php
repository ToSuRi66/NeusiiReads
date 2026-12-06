<?php
/**
 * Controlador REST JSON per a l'historial de lectures i rerelectures.
 *
 * Rutes:
 * - POST   /api/books/{id}/reread   -> startReread($id)
 * - POST   /api/books/{id}/sessions -> store($id)
 * - DELETE /api/sessions/{id}       -> destroy($id)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Book;
use App\Models\ReadingSession;
use InvalidArgumentException;
use Throwable;

final class ApiReadingSessionController extends Controller
{
    private Book $bookModel;
    private ReadingSession $sessionModel;

    public function __construct()
    {
        $this->bookModel = new Book();
        $this->sessionModel = new ReadingSession();
    }

    /**
     * POST /api/books/{id}/reread -> Arxiva la lectura actual i comença una rerelectura avui.
     */
    public function startReread(string $id): void
    {
        $bookId = $this->parseId($id);
        try {
            $result = $this->bookModel->startReread($bookId);
            if ($result === null) {
                $this->json(['error' => 'No s’ha trobat el llibre indicat.'], 404);
            }

            $this->json([
                'message' => 'Lectura anterior arxivada! Bona rerelectura.',
                'book'    => $result['book'],
                'session' => $result['session'],
            ], 201);
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error iniciant rerelectura: ' . $e->getMessage());
            $this->json(['error' => 'No s’ha pogut iniciar la rerelectura.'], 500);
        }
    }

    /**
     * POST /api/books/{id}/sessions -> Afegeix manualment una lectura anterior a l'historial.
     */
    public function store(string $id): void
    {
        $bookId = $this->parseId($id);
        if ($this->bookModel->find($bookId) === null) {
            $this->json(['error' => 'No s’ha trobat el llibre indicat.'], 404);
        }

        try {
            $input = $this->readJsonBody();
            $session = $this->sessionModel->create($bookId, $input);

            $this->json([
                'message' => 'Lectura afegida a l’historial.',
                'session' => $session,
            ], 201);
        } catch (InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error guardant sessió de lectura: ' . $e->getMessage());
            $this->json(['error' => 'No s’ha pogut guardar la lectura anterior.'], 500);
        }
    }

    /**
     * DELETE /api/sessions/{id} -> Elimina una sessió de l'historial de lectures.
     */
    public function destroy(string $id): void
    {
        $sessionId = $this->parseId($id);
        $existing = $this->sessionModel->find($sessionId);
        if ($existing === null) {
            $this->json(['error' => 'No s’ha trobat aquesta lectura a l’historial.'], 404);
        }

        $this->sessionModel->delete($sessionId);
        $this->bookModel->touch((int) $existing['book_id']);

        $this->json(['message' => 'Lectura eliminada de l’historial.']);
    }

    private function parseId(string $id): int
    {
        if (!ctype_digit($id)) {
            $this->json(['error' => 'Identificador no vàlid.'], 400);
        }

        return (int) $id;
    }
}
