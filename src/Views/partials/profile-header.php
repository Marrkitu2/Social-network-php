<?php
/**
 * Cabecera de perfil. @var array $profile @var array $stats @var bool $is_me @var bool $is_following
 * @var bool $follows_me @var string $csrf_token @var string $current_path
 */
$base = '/u/' . e($profile['username']);
$tabs = [$base => 'Publicaciones', "$base/followers" => 'Seguidores', "$base/following" => 'Siguiendo'];
$hue = crc32($profile['username']) % 360;
?>
<section class="card profile-header">
    <div class="profile-header__cover" style="--hue:<?= $hue ?>"></div>
    <div class="card-body">
        <div class="profile-header__top">
            <div class="profile-header__avatar"><?= avatar($profile, 120) ?></div>
            <div class="profile-header__actions">
                <?php if ($is_me): ?>
                    <a href="/settings" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Editar perfil</a>
                <?php else: ?>
                    <form action="<?= $base ?>/follow" method="post" class="js-follow" data-followers-target="#followers-count">
                        <?= csrf_field($csrf_token) ?>
                        <button class="btn <?= $is_following ? 'btn-outline-secondary is-following' : 'btn-primary' ?> btn-follow px-4"
                                data-follow-label="Seguir" data-following-label="Siguiendo">
                            <?= $is_following ? 'Siguiendo' : 'Seguir' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <h1 class="profile-header__name"><?= e($profile['name']) ?></h1>
        <p class="text-secondary mb-2">
            @<?= e($profile['username']) ?>
            <?php if ($follows_me && !$is_me): ?><span class="badge text-bg-light ms-1">Te sigue</span><?php endif; ?>
        </p>

        <?php if (!empty($profile['bio'])): ?>
            <p class="profile-header__bio"><?= render_text($profile['bio']) ?></p>
        <?php endif; ?>

        <ul class="profile-header__meta">
            <?php if (!empty($profile['location'])): ?>
                <li><i class="bi bi-geo-alt"></i><?= e($profile['location']) ?></li>
            <?php endif; ?>
            <?php if (!empty($profile['website'])): ?>
                <li><i class="bi bi-link-45deg"></i><a href="<?= e($profile['website']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(preg_replace('#^https?://(www\.)?#', '', $profile['website'])) ?></a></li>
            <?php endif; ?>
            <li><i class="bi bi-calendar3"></i>Se unió en <?= e(format_date($profile['created_at'], true)) ?></li>
        </ul>

        <div class="profile-header__stats">
            <span><strong><?= $stats['posts'] ?></strong> publicaciones</span>
            <a href="<?= $base ?>/followers"><strong id="followers-count"><?= $stats['followers'] ?></strong> seguidores</a>
            <a href="<?= $base ?>/following"><strong><?= $stats['following'] ?></strong> siguiendo</a>
        </div>
    </div>
    <nav class="profile-tabs">
        <?php foreach ($tabs as $href => $label): ?>
            <a href="<?= $href ?>" class="<?= rawurldecode($current_path) === html_entity_decode($href) ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
</section>
