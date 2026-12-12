<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/** Base de todos los controladores: atajos para pintar vistas y redirigir. */
abstract class Controller
{
    public function __construct(protected readonly App $app)
    {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = [], int $status = 200): Response
    {
        return Response::html($this->app->view->render($template, $data), $status);
    }

    protected function redirect(string $to, ?string $flashType = null, ?string $message = null): Response
    {
        if ($flashType !== null && $message !== null) {
            $this->app->session->flash($flashType, $message);
        }
        return Response::redirect($to);
    }

    /** Vuelve a la página anterior (solo si es de esta misma web). */
    protected function back(Request $request, string $fallback = '/'): string
    {
        $referer = $request->header('referer');
        $path = parse_url($referer, PHP_URL_PATH);
        $host = parse_url($referer, PHP_URL_HOST);
        $ownHost = parse_url($this->app->config['app']['url'], PHP_URL_HOST);
        if (is_string($path) && str_starts_with($path, '/') && ($host === null || $host === $ownHost || $host === $request->header('host'))) {
            $query = parse_url($referer, PHP_URL_QUERY);
            return $path . ($query ? '?' . $query : '');
        }
        return $fallback;
    }

    /** @return array<string, mixed> */
    protected function user(): array
    {
        return $this->app->auth->user() ?? throw new HttpException(401, 'Necesitas iniciar sesión.');
    }

    protected function userId(): int
    {
        return (int) $this->user()['id'];
    }

    protected function intParam(Request $request, string $name): int
    {
        $value = $request->params[$name] ?? '';
        if (!ctype_digit($value)) {
            throw HttpException::notFound();
        }
        return (int) $value;
    }
}
