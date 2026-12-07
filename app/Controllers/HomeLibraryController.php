<?php
/**
 * Controlador web `HomeLibraryController`: vista dedicada de l'Inventari de casa (`/casa`).
 * Separa clarament els llibres en propietat física/digital a casa dels llibres només llegits.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Book;

final class HomeLibraryController extends Controller
{
    private Book $bookModel;

    public function __construct()
    {
        $this->bookModel = new Book();
    }

    /**
     * GET /casa -> Biblioteca física / inventari de llibres a casa (llegits o pendents).
     */
    public function index(): void
    {
        $allBooks = $this->bookModel->all();

        $ownedBooks = [];
        $borrowedBooks = [];
        $unownedBooks = [];
        $ownedRead = 0;
        $ownedUnread = 0;
        $ownedReading = 0;
        $ownedLent = 0;
        $locationsSet = [];
        $seriesSet = [];

        foreach ($allBooks as $book) {
            if (empty($book['is_owned'])) {
                $unownedBooks[] = $book;
                if (!empty($book['borrowed_from'])) {
                    $borrowedBooks[] = $book;
                }
                continue;
            }

            $ownedBooks[] = $book;
            $status = (string) ($book['status'] ?? 'PER_LLEGIR');
            if ($status === 'LLEGIT') {
                $ownedRead++;
            } elseif ($status === 'LLEGINT') {
                $ownedReading++;
                $ownedUnread++;
            } else {
                $ownedUnread++;
            }

            if (!empty($book['lent_to'])) {
                $ownedLent++;
            }

            $loc = trim((string) ($book['shelf_location'] ?? ''));
            if ($loc !== '') {
                $locationsSet[mb_strtolower($loc, 'UTF-8')] = $loc;
            }

            $ser = trim((string) ($book['series_name'] ?? ''));
            if ($ser !== '') {
                $seriesSet[mb_strtolower($ser, 'UTF-8')] = $ser;
            }
        }

        $locations = array_values($locationsSet);
        natcasesort($locations);
        $series = array_values($seriesSet);
        natcasesort($series);

        $totalOwned = count($ownedBooks);
        $readPercent = $totalOwned > 0 ? (int) round(($ownedRead / $totalOwned) * 100) : 0;

        $this->render('home-library/index', [
            'pageTitle'      => 'Biblioteca de casa',
            'activeNav'      => 'home-library',
            'pageScripts'    => ['/assets/js/home-library.js', '/assets/js/roulette.js'],
            'ownedBooks'     => $ownedBooks,
            'borrowedBooks'  => $borrowedBooks,
            'unownedBooks'   => $unownedBooks,
            'locations'      => array_values($locations),
            'series'         => array_values($series),
            'inventoryStats' => [
                'total_owned'    => $totalOwned,
                'owned_read'     => $ownedRead,
                'owned_unread'   => $ownedUnread,
                'owned_reading'  => $ownedReading,
                'owned_lent'     => $ownedLent,
                'borrowed_count' => count($borrowedBooks),
                'read_percent'   => $readPercent,
            ],
        ]);
    }
}
