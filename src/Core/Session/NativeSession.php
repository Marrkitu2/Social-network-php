<?php

declare(strict_types=1);

namespace App\Core\Session;

/** Sesión de PHP con una configuración de cookie segura. */
final class NativeSession extends ArraySession
{
    public function __construct(bool $secureCookie)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name('conecta_session');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secureCookie, // solo por HTTPS en producción
                'httponly' => true,        // JavaScript no puede leer la cookie
                'samesite' => 'Lax',       // primera barrera contra CSRF
            ]);
            ini_set('session.use_strict_mode', '1');
            session_start();
        }
        $this->data = &$_SESSION;
    }

    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
