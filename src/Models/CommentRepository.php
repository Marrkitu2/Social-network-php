<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class CommentRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string, mixed>> comentarios de la publicación, del más antiguo al más nuevo */
    public function forPost(int $postId): array
    {
        return $this->db->all(
            'SELECT c.id, c.post_id, c.user_id, c.body, c.created_at, u.username, u.name, u.avatar_path
             FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.post_id = ?
             ORDER BY c.created_at, c.id',
            [$postId],
        );
    }

    /** @return array<string, mixed>|null comentario con el autor de la publicación (para comprobar permisos) */
    public function find(int $id): ?array
    {
        return $this->db->first(
            'SELECT c.*, p.user_id AS post_user_id FROM comments c JOIN posts p ON p.id = c.post_id WHERE c.id = ?',
            [$id],
        );
    }

    public function create(int $postId, int $userId, string $body): int
    {
        return $this->db->insert('comments', [
            'post_id' => $postId,
            'user_id' => $userId,
            'body' => $body,
            'created_at' => Database::now(),
        ]);
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM comments WHERE id = ?', [$id]);
    }
}
