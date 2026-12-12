<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Router propio. Las rutas usan parámetros con nombre:
 *
 *   $router->get('/u/{username}', [ProfileController::class, 'show']);
 *
 * Cada ruta puede tener "middlewares" (auth, guest) que se comprueban antes
 * de llamar al controlador.
 */
final class Router
{
    /** @var list<array{method: string, pattern: string, regex: string, handler: array{0: class-string, 1: string}, middleware: list<string>}> */
    private array $routes = [];

    /** @param array{0: class-string, 1: string} $handler */
    public function get(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function post(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<string> $middleware
     */
    private function add(string $method, string $pattern, array $handler, array $middleware): void
    {
        // "/posts/{id}" -> "#^/posts/(?P<id>[^/]+)$#"
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#u';
        $this->routes[] = compact('method', 'pattern', 'regex', 'handler', 'middleware');
    }

    /**
     * @return array{handler: array{0: class-string, 1: string}, params: array<string, string>, middleware: list<string>}
     */
    public function match(string $method, string $path): array
    {
        $pathExists = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            $pathExists = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return [
                'handler' => $route['handler'],
                'params' => array_map('rawurldecode', $params),
                'middleware' => $route['middleware'],
            ];
        }

        throw $pathExists ? new HttpException(405, 'Método no permitido.') : HttpException::notFound();
    }
}
