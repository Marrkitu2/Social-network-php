<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDOException;

final class LikeRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Da o quita el "me gusta". La clave primaria (user_id, post_id) impide
     * duplicados aunque lleguen dos clics a la vez.
     *
     * @return bool true si ahora le gusta, false si se ha quitado
     */
    public function toggle(int $userId, int $postId): bool
    {
        $deleted = $this->db->run('DELETE FROM likes WHERE user_id = ? AND post_id = ?', [$userId, $postId])->rowCount();
        if ($deleted > 0) {
            return false;
        }
        try {
            $this->db->insert('likes', ['user_id' => $userId, 'post_id' => $postId, 'created_at' => Database::now()]);
        } catch (PDOException $e) {
            if (!Database::isUniqueViolation($e)) {
                throw $e;
            }
        }
        return true;
    }

    public function count(int $postId): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM likes WHERE post_id = ?', [$postId]);
    }
}
