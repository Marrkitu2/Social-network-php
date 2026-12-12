<?php

declare(strict_types=1);

/*
 * Arranque común para la web, la consola y los tests.
 *
 * La aplicación no tiene dependencias en producción: este autoloader PSR-4
 * carga las clases del namespace App\ desde src/. Composer solo se usa en
 * desarrollo para PHPUnit.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/Core/helpers.php';

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
