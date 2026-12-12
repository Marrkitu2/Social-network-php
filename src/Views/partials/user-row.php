<?php
/** Fila de usuario con botón de seguir. @var array $person @var array $auth_user @var string $csrf_token @var bool $compact */
$compact ??= false;
$isMe = (int) $person['id'] === (int) $auth_user['id'];
$following = (bool) ($person['is_following'] ?? false);
?>
<div class="user-row">
    <a href="/u/<?= e($person['username']) ?>" class="user-row__link">
        <?= avatar($person, $compact ? 38 : 48) ?>
        <span class="user-row__text">
            <strong><?= e($person['name']) ?></strong>
            <span class="text-secondary">@<?= e($person['username']) ?></span>
            <?php if (!$compact && !empty($person['bio'])): ?>
                <span class="user-row__bio"><?= e($person['bio']) ?></span>
            <?php endif; ?>
        </span>
    </a>
    <?php if (!$isMe): ?>
        <form action="/u/<?= e($person['username']) ?>/follow" method="post" class="js-follow">
            <?= csrf_field($csrf_token) ?>
            <button class="btn btn-sm <?= $following ? 'btn-outline-secondary is-following' : 'btn-primary' ?> btn-follow"
                    data-follow-label="Seguir" data-following-label="Siguiendo">
                <?= $following ? 'Siguiendo' : 'Seguir' ?>
            </button>
        </form>
    <?php endif; ?>
</div>
