<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Limita los intentos fallidos de inicio de sesión (contra ataques de fuerza
 * bruta). Se guarda en la base de datos un hash de "IP + usuario", nunca el
 * dato en claro.
 */
final class RateLimiter
{
    public function __construct(
        private readonly Database $db,
        private readonly int $maxAttempts = 5,
        private readonly int $windowSeconds = 900,
    ) {
    }

    private static function key(string $ip, string $identifier): string
    {
        return hash('sha256', $ip . '|' . mb_strtolower($identifier));
    }

    private function since(): string
    {
        return gmdate('Y-m-d H:i:s', time() - $this->windowSeconds);
    }

    public function tooManyAttempts(string $ip, string $identifier): bool
    {
        $count = (int) $this->db->value(
            'SELECT COUNT(*) FROM login_attempts WHERE key_hash = ? AND attempted_at > ?',
            [self::key($ip, $identifier), $this->since()],
        );
        return $count >= $this->maxAttempts;
    }

    public function hit(string $ip, string $identifier): void
    {
        $this->db->insert('login_attempts', [
            'key_hash' => self::key($ip, $identifier),
            'attempted_at' => Database::now(),
        ]);
    }

    public function clear(string $ip, string $identifier): void
    {
        $this->db->run('DELETE FROM login_attempts WHERE key_hash = ?', [self::key($ip, $identifier)]);
        // Limpieza de intentos antiguos de cualquier usuario.
        $this->db->run('DELETE FROM login_attempts WHERE attempted_at <= ?', [$this->since()]);
    }
}
