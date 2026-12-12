<?php

declare(strict_types=1);

namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\CommentController;
use App\Controllers\FeedController;
use App\Controllers\FollowController;
use App\Controllers\LikeController;
use App\Controllers\NotificationController;
use App\Controllers\PostController;
use App\Controllers\ProfileController;
use App\Controllers\SearchController;
use App\Controllers\SettingsController;
use App\Core\Session\SessionInterface;
use App\Models\CommentRepository;
use App\Models\FollowRepository;
use App\Models\LikeRepository;
use App\Models\NotificationRepository;
use App\Models\PostRepository;
use App\Models\UserRepository;

/**
 * Núcleo de la aplicación: crea los servicios, define las rutas y convierte
 * cada Request en una Response. No toca superglobales, así que los tests
 * pueden usarla directamente sin servidor web.
 */
final class App
{
    public readonly Router $router;
    public readonly View $view;
    public readonly Csrf $csrf;
    public readonly Auth $auth;
    public readonly ImageUploader $uploader;
    public readonly RateLimiter $rateLimiter;

    public readonly UserRepository $users;
    public readonly PostRepository $posts;
    public readonly CommentRepository $comments;
    public readonly LikeRepository $likes;
    public readonly FollowRepository $follows;
    public readonly NotificationRepository $notifications;

    /** @param array<string, mixed> $config */
    public function __construct(
        public readonly array $config,
        public readonly Database $db,
        public readonly SessionInterface $session,
    ) {
        $this->users = new UserRepository($db);
        $this->posts = new PostRepository($db);
        $this->comments = new CommentRepository($db);
        $this->likes = new LikeRepository($db);
        $this->follows = new FollowRepository($db);
        $this->notifications = new NotificationRepository($db);

        $this->view = new View(dirname(__DIR__) . '/Views');
        $this->csrf = new Csrf($session);
        $this->auth = new Auth($session, $this->users);
        $this->rateLimiter = new RateLimiter($db);
        $this->uploader = new ImageUploader(
            $config['uploads']['path'],
            $config['uploads']['url'],
            $config['uploads']['max_bytes'],
        );

        $this->router = new Router();
        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        $r = $this->router;

        // Autenticación
        $r->get('/login', [AuthController::class, 'showLogin'], ['guest']);
        $r->post('/login', [AuthController::class, 'login'], ['guest']);
        $r->get('/register', [AuthController::class, 'showRegister'], ['guest']);
        $r->post('/register', [AuthController::class, 'register'], ['guest']);
        $r->post('/logout', [AuthController::class, 'logout'], ['auth']);

        // Feed y descubrimiento
        $r->get('/', [FeedController::class, 'home']);
        $r->get('/explore', [FeedController::class, 'explore'], ['auth']);
        $r->get('/search', [SearchController::class, 'index'], ['auth']);
        $r->get('/tags/{tag}', [SearchController::class, 'tag'], ['auth']);

        // Publicaciones, comentarios y likes
        $r->post('/posts', [PostController::class, 'store'], ['auth']);
        $r->get('/posts/{id}', [PostController::class, 'show'], ['auth']);
        $r->post('/posts/{id}/delete', [PostController::class, 'destroy'], ['auth']);
        $r->post('/posts/{id}/like', [LikeController::class, 'toggle'], ['auth']);
        $r->post('/posts/{id}/comments', [CommentController::class, 'store'], ['auth']);
        $r->post('/comments/{id}/delete', [CommentController::class, 'destroy'], ['auth']);

        // Perfiles y seguidores
        $r->get('/u/{username}', [ProfileController::class, 'show'], ['auth']);
        $r->get('/u/{username}/followers', [ProfileController::class, 'followers'], ['auth']);
        $r->get('/u/{username}/following', [ProfileController::class, 'following'], ['auth']);
        $r->post('/u/{username}/follow', [FollowController::class, 'toggle'], ['auth']);

        // Ajustes y notificaciones
        $r->get('/settings', [SettingsController::class, 'edit'], ['auth']);
        $r->post('/settings', [SettingsController::class, 'update'], ['auth']);
        $r->post('/settings/password', [SettingsController::class, 'password'], ['auth']);
        $r->post('/settings/avatar/delete', [SettingsController::class, 'deleteAvatar'], ['auth']);
        $r->get('/notifications', [NotificationController::class, 'index'], ['auth']);
    }

    public function handle(Request $request): Response
    {
        try {
            $route = $this->router->match($request->method, $request->path);
            $request->params = $route['params'];

            if ($request->method === 'POST') {
                $this->csrf->check($request);
            }
            foreach ($route['middleware'] as $middleware) {
                $response = $this->runMiddleware($middleware, $request);
                if ($response !== null) {
                    return $this->secure($response);
                }
            }

            $this->shareViewData($request);
            [$class, $method] = $route['handler'];
            $response = (new $class($this))->$method($request);
        } catch (HttpException $e) {
            $response = $this->errorResponse($request, $e->status, $e->getMessage());
        } catch (\Throwable $e) {
            error_log((string) $e);
            $message = $this->config['app']['debug'] ? $e->getMessage() : 'Algo ha fallado. Inténtalo de nuevo en unos minutos.';
            $response = $this->errorResponse($request, 500, $message);
        }

        return $this->secure($response);
    }

    private function runMiddleware(string $name, Request $request): ?Response
    {
        return match ($name) {
            'auth' => $this->auth->check() ? null : ($request->wantsJson()
                ? Response::json(['error' => 'Necesitas iniciar sesión.'], 401)
                : Response::redirect('/login')),
            'guest' => $this->auth->check() ? Response::redirect('/') : null,
            default => throw new \LogicException("Middleware desconocido: $name"),
        };
    }

    /** Datos que usan todas las vistas (usuario, token CSRF, avisos...). */
    private function shareViewData(Request $request): void
    {
        $user = $this->auth->user();
        $this->view->share('app_name', $this->config['app']['name']);
        $this->view->share('auth_user', $user);
        $this->view->share('csrf_token', $this->csrf->token());
        $this->view->share('current_path', $request->path);
        // Se calculan al pintar el layout (después del controlador): así una
        // redirección no "gasta" los avisos y el contador sale actualizado.
        $this->view->share('take_flashes', fn (): array => $this->session->takeFlashes());
        $this->view->share(
            'unread_notifications',
            fn (): int => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
        );
    }

    private function errorResponse(Request $request, int $status, string $message): Response
    {
        if ($request->wantsJson()) {
            return Response::json(['error' => $message], $status);
        }
        $this->shareViewData($request);
        $titles = [403 => 'Acceso denegado', 404 => 'Página no encontrada', 405 => 'Método no permitido', 419 => 'Página caducada', 500 => 'Error del servidor'];
        $html = $this->view->render('errors/error', [
            'title' => $titles[$status] ?? 'Error',
            'status' => $status,
            'message' => $message,
        ]);
        return Response::html($html, $status);
    }

    /** Cabeceras de seguridad en todas las respuestas. */
    private function secure(Response $response): Response
    {
        return $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->withHeader(
                'Content-Security-Policy',
                // Solo scripts propios: aunque se colase HTML en una publicación, no se ejecutaría.
                "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; "
                . "font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
            );
    }
}
