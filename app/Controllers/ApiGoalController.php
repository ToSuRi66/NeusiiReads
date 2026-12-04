<?php
/**
 * Controlador REST JSON per al repte anual de lectura (`/api/goals/{year}`).
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ReadingGoal;
use InvalidArgumentException;
use Throwable;

final class ApiGoalController extends Controller
{
    private ReadingGoal $goalModel;

    public function __construct()
    {
        $this->goalModel = new ReadingGoal();
    }

    /**
     * PUT /api/goals/{year} -> Defineix o actualitza l'objectiu anual de llibres.
     */
    public function upsert(string $year): void
    {
        if (!ctype_digit($year)) {
            $this->json(['error' => "L'any indicat no és vàlid."], 400);
        }

        try {
            $yearInt = (int) $year;
            $input = $this->readJsonBody();
            $rawTarget = $input['target_books'] ?? null;

            if ($rawTarget === null || $rawTarget === '') {
                $this->goalModel->delete($yearInt);
                $this->json([
                    'message'      => "Repte de {$yearInt} esborrat.",
                    'year'         => $yearInt,
                    'target_books' => null,
                ]);
            }

            if (!is_numeric($rawTarget)) {
                throw new InvalidArgumentException("Introdueix un número vàlid de llibres per al repte.");
            }

            $saved = $this->goalModel->upsert($yearInt, (int) $rawTarget);

            $this->json([
                'message'      => "Repte de {$yearInt} guardat: {$saved} llibres!",
                'year'         => $yearInt,
                'target_books' => $saved,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[NeusiiReads] Error en guardar repte anual: ' . $e->getMessage());
            $this->json(['error' => 'No s’ha pogut guardar el repte de lectura.'], 500);
        }
    }
}
