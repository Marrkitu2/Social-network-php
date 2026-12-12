<?php
/** @var array $notifications @var App\Core\View $view */
$view->share('title', 'Notificaciones');
$texts = [
    'like' => ['heart-fill', 'like', 'le ha gustado tu publicación'],
    'comment' => ['chat-fill', 'comment', 'ha comentado tu publicación'],
    'follow' => ['person-plus-fill', 'follow', 'ha empezado a seguirte'],
];
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        <h1 class="feed-title"><i class="bi bi-bell me-2"></i>Notificaciones</h1>
        <section class="card">
            <?php if ($notifications === []): ?>
                <div class="card-body text-center text-secondary py-5">
                    <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>
                    Todavía no tienes notificaciones.
                </div>
            <?php endif; ?>
            <ul class="notifications">
                <?php foreach ($notifications as $n): ?>
                    <?php [$icon, $kind, $text] = $texts[$n['type']] ?? ['bell', 'other', '']; ?>
                    <?php $href = $n['post_id'] ? '/posts/' . (int) $n['post_id'] : '/u/' . e($n['username']); ?>
                    <li class="notification<?= $n['read_at'] === null ? ' is-new' : '' ?>">
                        <span class="notification__icon notification__icon--<?= $kind ?>"><i class="bi bi-<?= $icon ?>"></i></span>
                        <a href="/u/<?= e($n['username']) ?>"><?= avatar($n, 40) ?></a>
                        <a href="<?= $href ?>" class="notification__text">
                            <strong><?= e($n['name']) ?></strong> <?= $text ?>
                            <?php if (!empty($n['post_body'])): ?>
                                <span class="notification__quote">«<?= e(mb_strimwidth($n['post_body'], 0, 80, '…')) ?>»</span>
                            <?php endif; ?>
                            <span class="text-secondary small d-block"><?= e(time_ago($n['created_at'])) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>
