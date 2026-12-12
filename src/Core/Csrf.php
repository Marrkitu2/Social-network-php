<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Session\SessionInterface;

/**
 * Protección CSRF: cada formulario lleva un token secreto ligado a la sesión.
 * Una web ajena no puede conocerlo, así que no puede enviar formularios
 * (publicar, seguir, borrar...) haciéndose pasar por el usuario.
 */
final class Csrf
{
    public function __construct(private readonly SessionInterface $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get('_csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('_csrf', $token);
        }
        return $token;
    }

    public function check(Request $request): void
    {
        $sent = $request->body['_csrf'] ?? $request->header('x-csrf-token');
        if (!is_string($sent) || !hash_equals($this->token(), $sent)) {
            throw new HttpException(419, 'La página ha caducado. Recárgala e inténtalo de nuevo.');
        }
    }
}
