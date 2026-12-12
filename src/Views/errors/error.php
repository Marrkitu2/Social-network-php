<?php
/** @var int $status @var string $title @var string $message @var App\Core\View $view */
$view->share('title', $title);
$icons = [403 => 'shield-lock', 404 => 'signpost-split', 419 => 'hourglass-split', 500 => 'bug'];
?>
<section class="error-page">
    <i class="bi bi-<?= $icons[$status] ?? 'exclamation-circle' ?>"></i>
    <p class="error-page__code"><?= $status ?></p>
    <h1><?= e($title) ?></h1>
    <p class="text-secondary"><?= e($message) ?></p>
    <a href="/" class="btn btn-primary mt-2">Volver al inicio</a>
</section>
