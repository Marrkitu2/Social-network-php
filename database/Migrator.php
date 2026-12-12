<?php

declare(strict_types=1);

namespace Database;

use App\Core\Database;

/** Crea (o borra) las tablas usando el esquema del motor configurado. */
final class Migrator
{
    private const TABLES = ['post_hashtags', 'login_attempts', 'notifications', 'follows', 'likes', 'comments', 'posts', 'users'];

    public static function migrate(Database $db): void
    {
        $sql = (string) file_get_contents(__DIR__ . "/schema.{$db->driver}.sql");
        foreach (self::statements($sql) as $statement) {
            $db->pdo->exec($statement);
        }
    }

    /** Borra todas las tablas (en orden inverso por las claves foráneas). */
    public static function dropAll(Database $db): void
    {
        foreach (self::TABLES as $table) {
            $db->pdo->exec("DROP TABLE IF EXISTS $table");
        }
    }

    /** @return list<string> */
    private static function statements(string $sql): array
    {
        $withoutComments = preg_replace('/--[^\n]*/', '', $sql);
        return array_values(array_filter(array_map('trim', explode(';', (string) $withoutComments))));
    }
}
