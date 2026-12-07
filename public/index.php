<?php
/**
 * Front Controller únic de NeusiiReads (`public/index.php`).
 *
 * Totes les peticions HTTP passen per aquí gràcies a `public/.htaccess`:
 * 1. Registra un autoloader PSR-4 senzill per a l'espai de noms `App\` -> `app/`.
 * 2. Carrega els helpers i garanteix que les migracions SQLite estiguin aplicades.
 * 3. Defineix les rutes MVC (Vistes HTML, API REST JSON, còpies de seguretat i portades).
 * 4. Despatxa la petició al Controlador corresponent.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// 1. Autoloader natiu de PHP per carregar automàticament les classes de `App\`
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// 2. Helpers (les migracions s'executen a entrypoint.sh en arrencar; aquí només com a xarxa de seguretat si falta la BD)
require_once BASE_PATH . '/config/helpers.php';

use App\Controllers\ApiBookController;
use App\Controllers\ApiBookSearchController;
use App\Controllers\ApiGoalController;
use App\Controllers\ApiQuoteController;
use App\Controllers\ApiReadingSessionController;
use App\Controllers\BackupController;
use App\Controllers\BookController;
use App\Controllers\HomeLibraryController;
use App\Controllers\QuoteController;
use App\Controllers\StatsController;
use App\Controllers\UploadController;
use App\Core\Database;
use App\Core\Router;

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (!str_starts_with($requestPath, '/uploads/') && !is_file(Database::getDatabasePath())) {
    require_once BASE_PATH . '/config/migrate.php';
    runMigrations(Database::getConnection());
}

// 3. Registre centralitzat de rutes MVC
$router = new Router();

// --- Vistes HTML ---
$router->get('/', [BookController::class, 'index']);
$router->get('/casa', [HomeLibraryController::class, 'index']);
$router->get('/cites', [QuoteController::class, 'index']);
$router->get('/estadistiques', [StatsController::class, 'index']);
$router->get('/llibres/nou', [BookController::class, 'create']);
$router->get('/llibres/{id}', [BookController::class, 'show']);
$router->get('/llibres/{id}/editar', [BookController::class, 'edit']);

// --- Còpies de seguretat i Paperera ---
$router->get('/copies', [BackupController::class, 'index']);
$router->get('/copies/descarregar-zip', [BackupController::class, 'downloadZip']);
$router->get('/copies/descarregar/{filename}', [BackupController::class, 'downloadLocal']);

// --- Servei segur de portades pujades (fora del DocumentRoot) ---
$router->get('/uploads/{filename}', [UploadController::class, 'show']);

// --- API REST JSON (Llibres, Cerca externa, Cerca global, Duplicats i Paperera) ---
$router->get('/api/search', [ApiBookController::class, 'globalSearch']);
$router->get('/api/books/search', [ApiBookSearchController::class, 'search']);
$router->get('/api/books/duplicates', [ApiBookController::class, 'duplicates']);
$router->get('/api/books/roulette', [ApiBookController::class, 'roulette']);
$router->post('/api/books/bulk-owned', [ApiBookController::class, 'bulkOwned']);
$router->get('/api/books', [ApiBookController::class, 'index']);
$router->post('/api/books', [ApiBookController::class, 'store']);
$router->get('/api/books/{id}', [ApiBookController::class, 'show']);
$router->put('/api/books/{id}', [ApiBookController::class, 'update']);
$router->patch('/api/books/{id}', [ApiBookController::class, 'patch']);
$router->delete('/api/books/{id}', [ApiBookController::class, 'destroy']);
$router->post('/api/books/{id}/restore', [ApiBookController::class, 'restore']);
$router->delete('/api/books/{id}/permanent', [ApiBookController::class, 'destroyPermanent']);

// --- API REST JSON (Repte anual de lectura) ---
$router->put('/api/goals/{year}', [ApiGoalController::class, 'upsert']);

// --- API REST JSON (Rerelectures i historial de lectures) ---
$router->post('/api/books/{id}/reread', [ApiReadingSessionController::class, 'startReread']);
$router->post('/api/books/{id}/sessions', [ApiReadingSessionController::class, 'store']);
$router->delete('/api/sessions/{id}', [ApiReadingSessionController::class, 'destroy']);

// --- API REST JSON (Cites preferides) ---
$router->get('/api/quotes/random', [ApiQuoteController::class, 'random']);
$router->get('/api/books/{id}/quotes', [ApiQuoteController::class, 'index']);
$router->post('/api/books/{id}/quotes', [ApiQuoteController::class, 'store']);
$router->put('/api/quotes/{id}', [ApiQuoteController::class, 'update']);
$router->delete('/api/quotes/{id}', [ApiQuoteController::class, 'destroy']);

// --- API REST JSON (Pujada i neteja de portades) ---
$router->post('/api/uploads', [UploadController::class, 'store']);
$router->delete('/api/uploads/{filename}', [UploadController::class, 'destroy']);

// --- API REST JSON (Còpies de seguretat i restauració) ---
$router->post('/api/backups', [BackupController::class, 'createManual']);
$router->post('/api/backups/restore-upload', [BackupController::class, 'restoreUpload']);
$router->post('/api/backups/restore-local', [BackupController::class, 'restoreLocal']);
$router->post('/api/backups/cleanup-orphans', [BackupController::class, 'cleanupOrphans']);

// 4. Despatxem la petició HTTP actual
$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
