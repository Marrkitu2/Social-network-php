<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Avisos de "le gusta tu publicación", "ha comentado" y "te sigue". */
final class NotificationRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** No se notifica a nadie de sus propias acciones. */
    public function notify(int $userId, int $actorId, string $type, ?int $postId = null): void
    {
        if ($userId === $actorId) {
            return;
        }
        $this->db->insert('notifications', [
            'user_id' => $userId,
            'actor_id' => $actorId,
            'type' => $type,
            'post_id' => $postId,
            'created_at' => Database::now(),
        ]);
    }

    /** Si se deshace la acción (quitar like, dejar de seguir), desaparece el aviso. */
    public function retract(int $userId, int $actorId, string $type, ?int $postId = null): void
    {
        $this->db->run(
            'DELETE FROM notifications WHERE user_id = ? AND actor_id = ? AND type = ? AND '
            . ($postId === null ? 'post_id IS NULL' : 'post_id = ?'),
            array_values(array_filter([$userId, $actorId, $type, $postId], static fn ($v) => $v !== null)),
        );
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $userId, int $limit = 50): array
    {
        return $this->db->all(
            'SELECT n.id, n.type, n.post_id, n.read_at, n.created_at,
                    a.username, a.name, a.avatar_path,
                    p.body AS post_body
             FROM notifications n
             JOIN users a ON a.id = n.actor_id
             LEFT JOIN posts p ON p.id = n.post_id
             WHERE n.user_id = ?
             ORDER BY n.created_at DESC, n.id DESC
             LIMIT ?',
            [$userId, $limit],
        );
    }

    public function markAllRead(int $userId): void
    {
        $this->db->run('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [Database::now(), $userId]);
    }
}
