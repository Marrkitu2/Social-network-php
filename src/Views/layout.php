<?php
/**
 * @var string $content
 * @var string $app_name
 * @var array|null $auth_user
 * @var string $csrf_token
 * @var callable $take_flashes
 * @var App\Core\View $view
 */
$pageTitle = isset($title) ? $title . ' · ' . $app_name : $app_name;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($csrf_token) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="<?= $auth_user ? 'is-auth' : 'is-guest' ?>">
<?= $view->partial('navbar') ?>

<main class="container-xl py-4">
    <?= $view->partial('flashes', ['flashes' => $take_flashes()]) ?>
    <?= $content ?>
</main>

<footer class="site-footer container-xl">
    <span><?= e($app_name) ?> · Red social de ejemplo hecha con PHP sin frameworks</span>
    <a href="https://github.com/Marrkitu2/Social-network-php" target="_blank" rel="noopener">Código en GitHub</a>
</footer>

<script src="/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="/assets/app.js"></script>
</body>
</html>
