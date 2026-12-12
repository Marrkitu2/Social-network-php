<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Publicaciones. Cada consulta trae también el autor, el número de likes y
 * comentarios y si al usuario que mira ya le gusta, en una sola consulta SQL
 * (sin el problema N+1 de hacer una consulta por publicación).
 */
final class PostRepository
{
    public const PER_PAGE = 15;

    public function __construct(private readonly Database $db)
    {
    }

    private function select(): string
    {
        return 'SELECT p.id, p.user_id, p.body, p.image_path, p.created_at,
                       u.username, u.name, u.avatar_path,
                       (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS like_count,
                       (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count,
                       EXISTS(SELECT 1 FROM likes ml WHERE ml.post_id = p.id AND ml.user_id = :viewer) AS liked
                FROM posts p
                JOIN users u ON u.id = p.user_id';
    }

    /**
     * Pagina pidiendo un elemento de más: si llega, hay página siguiente.
     *
     * @param array<string, mixed> $params
     * @return array{items: list<array<string, mixed>>, has_more: bool, page: int}
     */
    private function paginate(string $sql, array $params, int $page): array
    {
        $rows = $this->db->all(
            "$sql ORDER BY p.created_at DESC, p.id DESC LIMIT :limit OFFSET :offset",
            $params + ['limit' => self::PER_PAGE + 1, 'offset' => ($page - 1) * self::PER_PAGE],
        );
        $hasMore = count($rows) > self::PER_PAGE;
        return [
            'items' => array_map(self::normalize(...), array_slice($rows, 0, self::PER_PAGE)),
            'has_more' => $hasMore,
            'page' => $page,
        ];
    }

    /** @param array<string, mixed> $row */
    private static function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['user_id'] = (int) $row['user_id'];
        $row['like_count'] = (int) $row['like_count'];
        $row['comment_count'] = (int) $row['comment_count'];
        $row['liked'] = (bool) $row['liked'];
        return $row;
    }

    /** Inicio: tus publicaciones y las de la gente a la que sigues. */
    public function feed(int $viewerId, int $page): array
    {
        return $this->paginate(
            $this->select() . '
             WHERE p.user_id = :viewer
                OR p.user_id IN (SELECT followed_id FROM follows WHERE follower_id = :viewer)',
            ['viewer' => $viewerId],
            $page,
        );
    }

    /** Explorar: todas las publicaciones. */
    public function latest(int $viewerId, int $page): array
    {
        return $this->paginate($this->select(), ['viewer' => $viewerId], $page);
    }

    public function byUser(int $userId, int $viewerId, int $page): array
    {
        return $this->paginate($this->select() . ' WHERE p.user_id = :author', ['viewer' => $viewerId, 'author' => $userId], $page);
    }

    public function byTag(string $tag, int $viewerId, int $page): array
    {
        return $this->paginate(
            $this->select() . ' JOIN post_hashtags h ON h.post_id = p.id WHERE h.tag = :tag',
            ['viewer' => $viewerId, 'tag' => mb_strtolower($tag)],
            $page,
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $id, int $viewerId): ?array
    {
        $row = $this->db->first($this->select() . ' WHERE p.id = :id', ['viewer' => $viewerId, 'id' => $id]);
        return $row ? self::normalize($row) : null;
    }

    public function create(int $userId, string $body, ?string $imagePath): int
    {
        return $this->db->transaction(function () use ($userId, $body, $imagePath): int {
            $id = $this->db->insert('posts', [
                'user_id' => $userId,
                'body' => $body,
                'image_path' => $imagePath,
                'created_at' => Database::now(),
            ]);
            foreach (self::extractHashtags($body) as $tag) {
                $this->db->insert('post_hashtags', ['post_id' => $id, 'tag' => $tag]);
            }
            return $id;
        });
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM posts WHERE id = ?', [$id]);
    }

    /** @return list<string> hashtags en minúsculas y sin repetir */
    public static function extractHashtags(string $text): array
    {
        preg_match_all('~(?<![\w/&#])#([\p{L}\p{N}_]{2,40})~u', $text, $matches);
        return array_values(array_unique(array_map('mb_strtolower', $matches[1])));
    }

    /**
     * Hashtags más usados en los últimos días.
     *
     * @return list<array{tag: string, uses: int}>
     */
    public function trendingTags(int $days = 7, int $limit = 8): array
    {
        $rows = $this->db->all(
            'SELECT h.tag, COUNT(*) AS uses
             FROM post_hashtags h JOIN posts p ON p.id = h.post_id
             WHERE p.created_at >= :since
             GROUP BY h.tag
             ORDER BY uses DESC, h.tag
             LIMIT :limit',
            ['since' => gmdate('Y-m-d H:i:s', time() - $days * 86400), 'limit' => $limit],
        );
        return array_map(static fn (array $r): array => ['tag' => $r['tag'], 'uses' => (int) $r['uses']], $rows);
    }
}
