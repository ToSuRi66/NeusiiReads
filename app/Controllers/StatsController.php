<?php
/**
 * Controlador web `StatsController`: renderitza la pàgina d'Estadístiques ampliades i Recap (`/estadistiques`).
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\StatsService;

final class StatsController extends Controller
{
    private StatsService $statsService;

    public function __construct()
    {
        $this->statsService = new StatsService();
    }

    /**
     * GET /estadistiques — Estadístiques de lectura i Recap mensual / anual / històric.
     */
    public function index(): void
    {
        $rawYear = isset($_GET['any']) ? trim((string) $_GET['any']) : '';
        if ($rawYear === 'all') {
            $selectedYear = 'all';
        } elseif ($rawYear !== '' && ctype_digit($rawYear)) {
            $selectedYear = (int) $rawYear;
        } else {
            $selectedYear = (int) date('Y');
        }

        $selectedMonth = null;
        if ($selectedYear !== 'all' && isset($_GET['mes']) && ctype_digit((string) $_GET['mes'])) {
            $monthVal = (int) $_GET['mes'];
            if ($monthVal >= 1 && $monthVal <= 12) {
                $selectedMonth = $monthVal;
            }
        }

        $dashboard = $this->statsService->buildDashboard($selectedYear, $selectedMonth);

        $this->render('stats/index', [
            'pageTitle'   => 'Estadístiques i Recap',
            'activeNav'   => 'stats',
            'wideLayout'  => true,
            'dashboard'   => $dashboard,
            'pageScripts' => ['/assets/js/stats.js'],
        ]);
    }
}
