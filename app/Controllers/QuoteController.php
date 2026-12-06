<?php
/**
 * Controlador web `QuoteController`: renderitza la pàgina dedicada de Cites (`/cites`).
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Quote;

final class QuoteController extends Controller
{
    private Quote $quoteModel;

    public function __construct()
    {
        $this->quoteModel = new Quote();
    }

    /**
     * GET /cites -> Galeria i cercador de totes les cites del diari de lectura.
     */
    public function index(): void
    {
        $quotes = $this->quoteModel->allWithBooks();

        // Llista única de llibres que tenen cites per al selector de filtre
        $booksMap = [];
        foreach ($quotes as $q) {
            $bid = (int) $q['book_id'];
            if (!isset($booksMap[$bid])) {
                $booksMap[$bid] = [
                    'id'     => $bid,
                    'title'  => (string) $q['book_title'],
                    'author' => (string) $q['book_author'],
                    'count'  => 0,
                ];
            }
            $booksMap[$bid]['count']++;
        }

        $quotedBooks = array_values($booksMap);
        usort($quotedBooks, static fn(array $a, array $b): int => strcasecmp($a['title'], $b['title']));

        $this->render('quotes/index', [
            'pageTitle'   => 'Cites preferides',
            'activeNav'   => 'quotes',
            'pageScripts' => ['/assets/js/quotes.js'],
            'quotes'      => $quotes,
            'quotedBooks' => $quotedBooks,
        ]);
    }
}
