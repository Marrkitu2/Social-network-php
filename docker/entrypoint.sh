#!/bin/sh
set -e

# Espera a que MySQL acepte conexiones, crea las tablas y, la primera vez,
# carga los datos de ejemplo si SEED_DEMO_DATA=true.
php -r '
require "/var/www/html/src/bootstrap.php";
require "/var/www/html/database/Migrator.php";
require "/var/www/html/database/Seeder.php";
$config = require "/var/www/html/config/config.php";
for ($i = 1; ; $i++) {
    try { $db = new App\Core\Database($config["db"]); break; }
    catch (Throwable $e) {
        if ($i >= 30) { fwrite(STDERR, "No se puede conectar a la base de datos\n"); exit(1); }
        echo "Esperando a la base de datos ($i/30)...\n"; sleep(2);
    }
}
Database\Migrator::migrate($db);
if (getenv("SEED_DEMO_DATA") === "true" && !$db->value("SELECT 1 FROM users LIMIT 1")) {
    (new Database\Seeder($db, $config["uploads"]["path"]))->run();
    echo "Datos de ejemplo cargados (demo / Demo1234)\n";
}
'
chown -R www-data:www-data /var/www/html/public/uploads
exec "$@"
