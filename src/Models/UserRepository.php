<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Acceso a datos de usuarios. Ninguna consulta devuelve password_hash salvo findForLogin(). */
final class UserRepository
{
    private const PUBLIC_COLUMNS = 'id, username, name, email, bio, location, website, avatar_path, created_at';

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first('SELECT ' . self::PUBLIC_COLUMNS . ' FROM users WHERE id = ?', [$id]);
    }

    /** Busca sin distinguir mayúsculas (MySQL ya lo hace por su collation; SQLite por COLLATE NOCASE). */
    public function findByUsername(string $username): ?array
    {
        return $this->db->first('SELECT ' . self::PUBLIC_COLUMNS . ' FROM users WHERE username = ?', [$username]);
    }

    /** Acepta email o nombre de usuario. */
    public function findForLogin(string $identifier): ?array
    {
        return $this->db->first(
            'SELECT id, username, name, email, password_hash FROM users WHERE email = ? OR username = ?',
            [mb_strtolower($identifier), $identifier],
        );
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        return (bool) $this->db->value(
            'SELECT 1 FROM users WHERE email = ? AND id <> ?',
            [mb_strtolower($email), $exceptId ?? 0],
        );
    }

    public function usernameExists(string $username): bool
    {
        return (bool) $this->db->value('SELECT 1 FROM users WHERE username = ?', [$username]);
    }

    public function create(string $username, string $name, string $email, string $password): int
    {
        $now = Database::now();
        return $this->db->insert('users', [
            'username' => $username,
            'name' => $name,
            'email' => mb_strtolower($email),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @param array<string, string|null> $data */
    public function updateProfile(int $id, array $data): void
    {
        $allowed = array_intersect_key($data, array_flip(['name', 'email', 'bio', 'location', 'website', 'avatar_path']));
        $allowed['updated_at'] = Database::now();
        $set = implode(', ', array_map(static fn ($c) => "$c = :$c", array_keys($allowed)));
        $this->db->run("UPDATE users SET $set WHERE id = :id", $allowed + ['id' => $id]);
    }

    public function passwordMatches(int $id, string $password): bool
    {
        $hash = $this->db->value('SELECT password_hash FROM users WHERE id = ?', [$id]);
        return is_string($hash) && password_verify($password, $hash);
    }

    public function updatePassword(int $id, string $password): void
    {
        $this->db->run(
            'UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), Database::now(), $id],
        );
    }

    /** Si el algoritmo de hash por defecto de PHP cambia, se actualiza en el siguiente login. */
    public function rehashIfNeeded(int $id, string $hash, string $password): void
    {
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->updatePassword($id, $password);
        }
    }

    /** @return array{posts: int, followers: int, following: int} */
    public function stats(int $id): array
    {
        $row = $this->db->first(
            'SELECT
                (SELECT COUNT(*) FROM posts WHERE user_id = :id) AS posts,
                (SELECT COUNT(*) FROM follows WHERE followed_id = :id) AS followers,
                (SELECT COUNT(*) FROM follows WHERE follower_id = :id) AS following',
            ['id' => $id],
        );
        return array_map('intval', $row ?? ['posts' => 0, 'followers' => 0, 'following' => 0]);
    }

    /** @return list<array<string, mixed>> */
    public function search(string $term, int $viewerId, int $limit = 30): array
    {
        $like = Database::likePattern($term);
        return $this->db->all(
            'SELECT u.id, u.username, u.name, u.bio, u.avatar_path,
                    EXISTS(SELECT 1 FROM follows f WHERE f.follower_id = :viewer AND f.followed_id = u.id) AS is_following
             FROM users u
             WHERE u.username LIKE :term ESCAPE \'!\' OR u.name LIKE :term ESCAPE \'!\'
             ORDER BY u.username = :exact DESC, u.name
             LIMIT :limit',
            ['term' => $like, 'viewer' => $viewerId, 'exact' => $term, 'limit' => $limit],
        );
    }

    /**
     * Sugerencias de "a quién seguir": personas a las que aún no sigues,
     * primero las que siguen tus contactos y después las más seguidas.
     *
     * @return list<array<string, mixed>>
     */
    public function suggestions(int $viewerId, int $limit = 5): array
    {
        return $this->db->all(
            'SELECT u.id, u.username, u.name, u.bio, u.avatar_path,
                    (SELECT COUNT(*) FROM follows f2
                       JOIN follows mine ON mine.followed_id = f2.follower_id AND mine.follower_id = :viewer
                      WHERE f2.followed_id = u.id) AS mutual,
                    (SELECT COUNT(*) FROM follows f3 WHERE f3.followed_id = u.id) AS followers
             FROM users u
             WHERE u.id <> :viewer
               AND NOT EXISTS (SELECT 1 FROM follows f WHERE f.follower_id = :viewer AND f.followed_id = u.id)
             ORDER BY mutual DESC, followers DESC, u.id DESC
             LIMIT :limit',
            ['viewer' => $viewerId, 'limit' => $limit],
        );
    }
}
