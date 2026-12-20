<?php
/**
 * Controlador de vistes HTML per als llibres (`BookController`).
 *
 * Responsabilitat (capa Controller en MVC):
 * Coordina els Models (`Book`, `Quote`) i passa les dades netes a les Vistes (`app/Views/books/`).
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BackupService;
use App\Models\Book;
use App\Models\Quote;
use App\Models\ReadingGoal;
use App\Models\ReadingSession;

final class BookController extends Controller
{
    private Book $bookModel;
    private Quote $quoteModel;
    private ReadingGoal $goalModel;
    private ReadingSession $sessionModel;
    private BackupService $backupService;

    public function __construct()
    {
        $this->bookModel = new Book();
        $this->quoteModel = new Quote();
        $this->goalModel = new ReadingGoal();
        $this->sessionModel = new ReadingSession();
        $this->backupService = new BackupService();
    }

    /**
     * GET / -> Prestatgeria principal amb estadístiques i graella de portades.
     */
    public function index(): void
    {
        $books = $this->bookModel->all();
        $stats = $this->bookModel->computeStats($books);
        $annualGoal = $this->goalModel->findByYear((int) $stats['current_year']);
        $backupStatus = $this->backupService->getExternalBackupStatus(count($books));
        $randomQuote = $this->quoteModel->findRandomWithBook();
        $totalQuotesCount = $randomQuote !== null ? $this->quoteModel->countActive() : 0;
        $inProgressSeries = $this->bookModel->computeInProgressSeries($books);

        $this->render('books/index', [
            'pageTitle'        => 'Prestatgeria',
            'activeNav'        => 'shelf',
            'pageScripts'      => ['/assets/js/shelf.js', '/assets/js/roulette.js'],
            'books'            => $books,
            'stats'            => $stats,
            'annualGoal'       => $annualGoal,
            'backupStatus'     => $backupStatus,
            'randomQuote'      => $randomQuote,
            'totalQuotesCount' => $totalQuotesCount,
            'inProgressSeries' => $inProgressSeries,
        ]);
    }

    /**
     * GET /llibres/nou -> Formulari per afegir un llibre nou.
     */
    public function create(): void
    {
        $presetOwned = isset($_GET['casa']) && (string) $_GET['casa'] === '1';

        $this->render('books/form', [
            'pageTitle'     => $presetOwned ? 'Afegir llibre a casa' : 'Afegir llibre',
            'activeNav'     => $presetOwned ? 'home-library' : 'new',
            'pageScripts'   => ['/assets/js/book-form.js'],
            'isEditing'     => false,
            'book'          => null,
            'presetOwned'   => $presetOwned,
            'usedGenres'    => $this->bookModel->allUsedGenres(),
            'usedSeries'    => $this->bookModel->allUsedSeries(),
            'usedLocations' => $this->bookModel->allUsedShelfLocations(),
        ]);
    }

    /**
     * GET /llibres/{id} -> Fitxa detallada del llibre (pàgina del diari).
     */
    public function show(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->render('books/not-found', ['pageTitle' => 'Llibre no trobat', 'activeNav' => ''], 404);
            return;
        }

        $bookId = (int) $id;
        $book = $this->bookModel->find($bookId);

        if ($book === null) {
            $this->render('books/not-found', ['pageTitle' => 'Llibre no trobat', 'activeNav' => ''], 404);
            return;
        }

        $quotes = $this->quoteModel->findByBookId($bookId);
        $readingSessions = $this->sessionModel->findByBookId($bookId);
        $seriesBooks = !empty($book['series_name'])
            ? $this->bookModel->findBySeries((string) $book['series_name'])
            : [];
        $seriesSummary = !empty($seriesBooks)
            ? $this->bookModel->summarizeSeries($seriesBooks)
            : null;

        $this->render('books/show', [
            'pageTitle'       => $book['title'],
            'activeNav'       => 'detail',
            'pageScripts'     => ['/assets/js/book-detail.js'],
            'book'            => $book,
            'quotes'          => $quotes,
            'readingSessions' => $readingSessions,
            'seriesBooks'     => $seriesBooks,
            'seriesSummary'   => $seriesSummary,
            'usedLocations'   => $this->bookModel->allUsedShelfLocations(),
        ]);
    }

    /**
     * GET /llibres/{id}/editar -> Formulari per editar un llibre existent.
     */
    public function edit(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->render('books/not-found', ['pageTitle' => 'Llibre no trobat', 'activeNav' => ''], 404);
            return;
        }

        $book = $this->bookModel->find((int) $id);
        if ($book === null) {
            $this->render('books/not-found', ['pageTitle' => 'Llibre no trobat', 'activeNav' => ''], 404);
            return;
        }

        $this->render('books/form', [
            'pageTitle'     => 'Editar: ' . $book['title'],
            'activeNav'     => 'detail',
            'pageScripts'   => ['/assets/js/book-form.js'],
            'isEditing'     => true,
            'book'          => $book,
            'presetOwned'   => false,
            'usedGenres'    => $this->bookModel->allUsedGenres(),
            'usedSeries'    => $this->bookModel->allUsedSeries(),
            'usedLocations' => $this->bookModel->allUsedShelfLocations(),
        ]);
    }
}
