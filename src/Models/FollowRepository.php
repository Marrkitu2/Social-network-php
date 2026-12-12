<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDOException;

final class FollowRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function isFollowing(int $followerId, int $followedId): bool
    {
        return (bool) $this->db->value(
            'SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ?',
            [$followerId, $followedId],
        );
    }

    /** @return bool true si ahora le sigue, false si ha dejado de seguirle */
    public function toggle(int $followerId, int $followedId): bool
    {
        $deleted = $this->db->run(
            'DELETE FROM follows WHERE follower_id = ? AND followed_id = ?',
            [$followerId, $followedId],
        )->rowCount();
        if ($deleted > 0) {
            return false;
        }
        try {
            $this->db->insert('follows', [
                'follower_id' => $followerId,
                'followed_id' => $followedId,
                'created_at' => Database::now(),
            ]);
        } catch (PDOException $e) {
            if (!Database::isUniqueViolation($e)) {
                throw $e;
            }
        }
        return true;
    }

    /** @return list<array<string, mixed>> seguidores de un usuario */
    public function followers(int $userId, int $viewerId): array
    {
        return $this->list('f.followed_id = :user', 'f.follower_id', $userId, $viewerId);
    }

    /** @return list<array<string, mixed>> usuarios a los que sigue */
    public function following(int $userId, int $viewerId): array
    {
        return $this->list('f.follower_id = :user', 'f.followed_id', $userId, $viewerId);
    }

    /** @return list<array<string, mixed>> */
    private function list(string $where, string $joinColumn, int $userId, int $viewerId): array
    {
        return $this->db->all(
            "SELECT u.id, u.username, u.name, u.bio, u.avatar_path,
                    EXISTS(SELECT 1 FROM follows v WHERE v.follower_id = :viewer AND v.followed_id = u.id) AS is_following
             FROM follows f JOIN users u ON u.id = $joinColumn
             WHERE $where
             ORDER BY f.created_at DESC",
            ['user' => $userId, 'viewer' => $viewerId],
        );
    }
}
