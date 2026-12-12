<?php

declare(strict_types=1);

/*
 * Configuración. Los valores salen de variables de entorno (o del fichero
 * .env en la raíz) para no guardar contraseñas en el código.
 */

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

$env = static function (string $key, ?string $default = null): ?string {
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
};

return [
    'app' => [
        'name' => $env('APP_NAME', 'Conecta'),
        'env' => $env('APP_ENV', 'production'),
        'debug' => $env('APP_DEBUG', 'false') === 'true',
        'url' => rtrim($env('APP_URL', 'http://localhost:8000'), '/'),
    ],
    'db' => [
        // "sqlite" para desarrollo sin instalar nada; "mysql" en producción.
        'driver' => $env('DB_DRIVER', 'sqlite'),
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'database' => $env('DB_DATABASE', 'conecta'),
        'username' => $env('DB_USERNAME', 'root'),
        'password' => $env('DB_PASSWORD', ''),
        'sqlite_path' => $env('DB_SQLITE_PATH', dirname(__DIR__) . '/database/conecta.sqlite'),
    ],
    'uploads' => [
        'path' => dirname(__DIR__) . '/public/uploads',
        'url' => '/uploads',
        'max_bytes' => 5 * 1024 * 1024,
    ],
];
