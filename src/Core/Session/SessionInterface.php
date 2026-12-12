<?php

declare(strict_types=1);

namespace App\Core\Session;

/**
 * La aplicación trabaja con esta interfaz y no con $_SESSION directamente:
 * en producción se usa NativeSession y en los tests ArraySession.
 */
interface SessionInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    public function remove(string $key): void;

    /** Cambia el id de sesión (tras iniciar sesión, contra el robo de sesiones). */
    public function regenerate(): void;

    public function destroy(): void;

    /** Mensaje que se muestra una sola vez en la siguiente página. */
    public function flash(string $type, string $message): void;

    /** @return list<array{type: string, message: string}> */
    public function takeFlashes(): array;
}
