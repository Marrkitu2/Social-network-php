<?php

declare(strict_types=1);

/*
 * Front controller: todas las peticiones entran por aquí.
 * public/ es la única carpeta accesible desde el navegador; el código,
 * la configuración y la base de datos quedan fuera de su alcance.
 */

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session\NativeSession;

require dirname(__DIR__) . '/src/bootstrap.php';

// Con el servidor integrado de PHP (php bin/console serve), los ficheros
// estáticos (CSS, JS, imágenes) se sirven directamente.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

$config = require dirname(__DIR__) . '/config/config.php';

ini_set('display_errors', $config['app']['debug'] ? '1' : '0');

$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$app = new App($config, new Database($config['db']), new NativeSession($https));
$app->handle(Request::fromGlobals())->send();
