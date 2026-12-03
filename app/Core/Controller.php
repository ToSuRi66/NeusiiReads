<?php
/**
 * Controlador base de l'arquitectura MVC.
 *
 * Proporciona mètodes reutilitzables per a tots els controladors:
 * - `render()` per injectar una vista dins del layout mestre (`app/Views/layouts/main.php`).
 * - `json()` per enviar respostes JSON netes als endpoints de l'API.
 * - `readJsonBody()` per llegir i validar dades JSON rebudes per POST/PUT/PATCH.
 */

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /**
     * Renderitza una vista dins del layout principal HTML5.
     *
     * @param string $view Ruta relativa dins d'app/Views/ sense extensió (ex: 'books/index')
     * @param array<string, mixed> $data Variables accessibles dins la vista
     */
    protected function render(string $view, array $data = [], int $statusCode = 200): void
    {
        http_response_code($statusCode);

        $viewPath = dirname(__DIR__) . '/Views/' . $view . '.php';
        $layoutPath = dirname(__DIR__) . '/Views/layouts/main.php';

        if (!is_file($viewPath)) {
            throw new \RuntimeException("Vista no trobada: {$view}");
        }

        // Convertim les claus de $data en variables locals de manera controlada
        extract($data, EXTR_SKIP);

        // Capturem la sortida de la vista dins del buffer per injectar-la al layout
        ob_start();
        require $viewPath;
        $content = (string) ob_get_clean();

        require $layoutPath;
    }

    /**
     * Accés públic controlat per permetre al Router renderitzar pàgines d'error (404).
     *
     * @param array<string, mixed> $data
     */
    public function renderPublicView(string $view, array $data = [], int $statusCode = 404): void
    {
        $this->render($view, $data, $statusCode);
    }

    /**
     * Envia una resposta JSON estandarditzada i atura l'execució.
     *
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Llegeix i descodifica el cos JSON d'una petició HTTP.
     *
     * @return array<string, mixed>
     */
    protected function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $this->json(['error' => 'El format JSON enviat no és vàlid.'], 400);
        }

        return $decoded;
    }

    /**
     * Redirigeix el navegador cap a una ruta interna.
     */
    protected function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}
