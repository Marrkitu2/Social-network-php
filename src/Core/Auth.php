<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Session\SessionInterface;
use App\Models\UserRepository;

/** Usuario que ha iniciado sesión. */
final class Auth
{
    /** @var array<string, mixed>|null|false  false = aún no se ha consultado */
    private array|null|false $user = false;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly UserRepository $users,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        if ($this->user === false) {
            $id = $this->session->get('user_id');
            $this->user = is_int($id) ? $this->users->find($id) : null;
        }
        return $this->user;
    }

    public function id(): ?int
    {
        return $this->user()['id'] ?? null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function login(array $user): void
    {
        // Nuevo id de sesión: si alguien conocía el anterior, deja de servirle.
        $this->session->regenerate();
        $this->session->set('user_id', (int) $user['id']);
        $this->user = $user;
    }

    public function logout(): void
    {
        $this->session->destroy();
        $this->user = null;
    }

    /** Fuerza a volver a leer el usuario (tras editar el perfil). */
    public function refresh(): void
    {
        $this->user = false;
    }
}
