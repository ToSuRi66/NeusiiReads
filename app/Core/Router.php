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
        $isHead = ($httpMethod === 'HEAD');
        $matchMethod = $isHead ? 'GET' : $httpMethod;
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $normalizedPath = '/' . trim($path, '/');

        // Protecció CSRF per a peticions d'escriptura (bloqueja peticions cross-site)
        if (in_array($httpMethod, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $csrfError = $this->validateSameOriginAndAjax($normalizedPath);
            if ($csrfError !== null) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => $csrfError], JSON_UNESCAPED_UNICODE);
                return;
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $matchMethod) {
                continue;
            }

            if (preg_match($route['regex'], $normalizedPath, $matches)) {
                // Extraiem només els paràmetres amb nom (ex: 'id', 'filename') i els descodifiquem
                $params = array_map(
                    static fn(string $value): string => rawurldecode($value),
                    array_filter(
                        $matches,
                        static fn(int|string $key): bool => is_string($key),
                        ARRAY_FILTER_USE_KEY
                    )
                );

                [$controllerClass, $action] = $route['handler'];
                $controller = new $controllerClass();
                if ($isHead) {
                    ob_start();
                    $controller->$action(...array_values($params));
                    ob_end_clean();
                } else {
                    $controller->$action(...array_values($params));
                }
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

    /**
     * Comprova que les peticions d'escriptura provinguin del mateix origen i d'una crida AJAX pròpia.
     */
    private function validateSameOriginAndAjax(string $normalizedPath): ?string
    {
        $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));

        if ($origin !== '' && $host !== '') {
            $originScheme = strtolower((string) parse_url($origin, PHP_URL_SCHEME));
            $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
            $originPort = parse_url($origin, PHP_URL_PORT);

            $isDefaultOriginPort = ($originScheme === 'http' && $originPort === 80)
                || ($originScheme === 'https' && $originPort === 443);
            $originAuthority = ($originPort !== null && !$isDefaultOriginPort)
                ? ($originHost . ':' . $originPort)
                : $originHost;

            $normalizedHost = $host;
            if ($originScheme === 'http' && str_ends_with($normalizedHost, ':80')) {
                $normalizedHost = substr($normalizedHost, 0, -3);
            } elseif ($originScheme === 'https' && str_ends_with($normalizedHost, ':443')) {
                $normalizedHost = substr($normalizedHost, 0, -4);
            }

            if ($originAuthority !== $normalizedHost) {
                return 'Petició bloquejada per seguretat (origen no autoritzat).';
            }
        }

        if (str_starts_with($normalizedPath, '/api/')) {
            $requestedWith = strtolower(trim((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')));
            if ($requestedWith !== 'xmlhttprequest') {
                return 'Petició bloquejada per seguretat (falta la capçalera X-Requested-With).';
            }
        }

        return null;
    }
}
