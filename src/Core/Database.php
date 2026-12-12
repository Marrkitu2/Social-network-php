<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Envoltorio fino sobre PDO. Todas las consultas usan sentencias preparadas,
 * así que los valores nunca se concatenan dentro del SQL.
 */
final class Database
{
    public readonly PDO $pdo;
    public readonly string $driver;

    /** @param array<string, mixed> $config */
    public function __construct(array $config)
    {
        $this->driver = $config['driver'];
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($this->driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config['host'],
                $config['port'],
                $config['database'],
            );
            $this->pdo = new PDO($dsn, $config['username'], $config['password'], $options);
            $this->pdo->exec("SET time_zone = '+00:00'");
        } else {
            $this->pdo = new PDO('sqlite:' . $config['sqlite_path'], null, null, $options);
            $this->pdo->exec('PRAGMA foreign_keys = ON');
        }
    }

    /** @param array<string|int, mixed> $params */
    public function run(string $sql, array $params = []): PDOStatement
    {
        [$sql, $params] = self::expandNamedParams($sql, $params);
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue(is_int($key) ? $key + 1 : ':' . ltrim($key, ':'), $value, $type);
        }
        $statement->execute();
        return $statement;
    }

    /**
     * MySQL con sentencias preparadas nativas no permite repetir un mismo
     * parámetro con nombre (:id ... :id). Se renombra cada aparición
     * (:id__1, :id__2...) para poder escribir las consultas con naturalidad.
     *
     * @param array<string|int, mixed> $params
     * @return array{0: string, 1: array<string|int, mixed>}
     */
    private static function expandNamedParams(string $sql, array $params): array
    {
        if ($params === [] || array_is_list($params)) {
            return [$sql, $params];
        }
        $expanded = [];
        $counter = [];
        $sql = preg_replace_callback('/(?<!:):([a-zA-Z_]\w*)/', static function (array $m) use ($params, &$expanded, &$counter): string {
            $name = $m[1];
            if (!array_key_exists($name, $params)) {
                return $m[0];
            }
            $counter[$name] = ($counter[$name] ?? 0) + 1;
            $alias = $name . '__' . $counter[$name];
            $expanded[$alias] = $params[$name];
            return ':' . $alias;
        }, $sql);
        return [$sql, $expanded];
    }

    /** Patrón para LIKE con los comodines escapados. Úsalo con: LIKE :x ESCAPE '!' */
    public static function likePattern(string $term): string
    {
        return '%' . preg_replace('/[!%_]/', '!$0', $term) . '%';
    }

    /** @return array<string, mixed>|null */
    public function first(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function value(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** @param array<string, mixed> $data */
    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', array_map(static fn ($c) => ":$c", $columns)),
        );
        $this->run($sql, $data);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $callback();
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Clave única duplicada, en MySQL (1062) y en SQLite (código 19 / "UNIQUE"). */
    public static function isUniqueViolation(PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === 1062
            || str_contains($e->getMessage(), 'UNIQUE constraint failed')
            || ($e->getCode() === '23000' && str_contains($e->getMessage(), 'Duplicate'));
    }

    /** Fecha actual en UTC, en el formato que entienden MySQL y SQLite. */
    public static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}
