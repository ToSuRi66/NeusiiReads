<?php
/**
 * Encaminador (Router) lleuger per a l'arquitectura MVC de NeusiiReads.
 *
 * Permet registrar rutes netes amb paràmetres dinàmics, per exemple:
 *   $router->get('/llibres/{id}', [BookController::class, 'show']);
 *   $router->delete('/api/quotes/{id}', [ApiQuoteController::class, 'destroy']);
 */

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /**
     * @var array<int, array{method: string, pattern: string, regex: string, handler: array{0: class-string, 1: string}}>
     */
    private array $routes = [];

    /**
     * Registra una ruta GET.
     *
     * @param array{0: class-string, 1: string} $handler
     */
    public function get(string $pattern, array $handler): void
    {
        $this->addRoute('GET', $pattern, $handler);
    }

    /**
     * Registra una ruta POST.
     *
     * @param array{0: class-string, 1: string} $handler
     */
    public function post(string $pattern, array $handler): void
    {
        $this->addRoute('POST', $pattern, $handler);
    }

    /**
     * Registra una ruta PUT.
     *
     * @param array{0: class-string, 1: string} $handler
     */
    public function put(string $pattern, array $handler): void
    {
        $this->addRoute('PUT', $pattern, $handler);
    }

    /**
     * Registra una ruta PATCH.
     *
     * @param array{0: class-string, 1: string} $handler
     */
    public function patch(string $pattern, array $handler): void
    {
        $this->addRoute('PATCH', $pattern, $handler);
    }

    /**
     * Registra una ruta DELETE.
     *
     * @param array{0: class-string, 1: string} $handler
     */
    public function delete(string $pattern, array $handler): void
    {
        $this->addRoute('DELETE', $pattern, $handler);
    }

    /**
     * Converteix un patró com `/llibres/{id}` en una expressió regular amb grups anomenats.
     *
     * @param array{0: class-string, 1: string} $handler
     */
    private function addRoute(string $method, string $pattern, array $handler): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '/') {
            $regex = '#^/$#';
        } else {
            $escaped = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $normalized);
            $regex = '#^' . $escaped . '$#';
        }

        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $normalized,
            'regex'   => $regex,
            'handler' => $handler,
        ];
    }

    /**
     * Resol la petició actual contra les rutes registrades i executa el controlador corresponent.
     */
    public function dispatch(string $method, string $uri): void
    {
        $httpMethod = strtoupper($method);
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $normalizedPath = '/' . trim($path, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $httpMethod) {
                continue;
            }

            if (preg_match($route['regex'], $normalizedPath, $matches)) {
                // Extraiem només els paràmetres amb nom (ex: 'id', 'filename')
                $params = array_filter(
                    $matches,
                    static fn(int|string $key): bool => is_string($key),
                    ARRAY_FILTER_USE_KEY
                );

                [$controllerClass, $action] = $route['handler'];
                $controller = new $controllerClass();
                $controller->$action(...array_values($params));
                return;
            }
        }

        // Si és una ruta de l'API retornem 404 en JSON; sinó, la vista 404 en HTML
        if (str_starts_with($normalizedPath, '/api/')) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Endpoint no trobat.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        http_response_code(404);
        $baseController = new class extends Controller {};
        $baseController->renderPublicView('books/not-found', [
            'pageTitle' => 'Pàgina no trobada',
            'activeNav' => '',
        ]);
    }
}
