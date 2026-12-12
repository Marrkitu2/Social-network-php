<?php
/** @var array $feed @var array $suggestions @var array $trending @var array $stats @var array $auth_user @var App\Core\View $view */
$view->share('title', 'Inicio');
?>
<div class="row g-4">
    <div class="col-lg-3 d-none d-lg-block">
        <aside class="card profile-mini">
            <div class="profile-mini__cover"></div>
            <div class="card-body text-center">
                <a href="/u/<?= e($auth_user['username']) ?>" class="profile-mini__avatar"><?= avatar($auth_user, 72) ?></a>
                <h2 class="h6 mb-0 mt-2"><?= e($auth_user['name']) ?></h2>
                <p class="text-secondary small mb-3">@<?= e($auth_user['username']) ?></p>
                <div class="profile-mini__stats">
                    <a href="/u/<?= e($auth_user['username']) ?>"><strong><?= $stats['posts'] ?></strong><span>Posts</span></a>
                    <a href="/u/<?= e($auth_user['username']) ?>/followers"><strong><?= $stats['followers'] ?></strong><span>Seguidores</span></a>
                    <a href="/u/<?= e($auth_user['username']) ?>/following"><strong><?= $stats['following'] ?></strong><span>Siguiendo</span></a>
                </div>
            </div>
        </aside>
    </div>

    <div class="col-lg-6 col-md-8">
        <?= $view->partial('composer') ?>
        <h1 class="feed-title">Tu inicio</h1>
        <?= $view->partial('feed', [
            'feed' => $feed,
            'empty' => 'Aún no hay nada por aquí. <a href="/explore">Explora</a> y sigue a gente para llenar tu inicio.',
        ]) ?>
    </div>

    <div class="col-lg-3 col-md-4">
        <?= $view->partial('sidebar', ['suggestions' => $suggestions, 'trending' => $trending]) ?>
    </div>
</div>
