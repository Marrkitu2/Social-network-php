<?php
/**
 * Tarjeta de publicación.
 * @var array $post @var array $auth_user @var string $csrf_token
 * @var bool $full  true en la página de la publicación (sin enlace a sí misma)
 */
$full ??= false;
$isMine = (int) $post['user_id'] === (int) $auth_user['id'];
$url = '/posts/' . $post['id'];
?>
<article class="card post" id="post-<?= $post['id'] ?>">
    <div class="card-body">
        <header class="post__header">
            <a href="/u/<?= e($post['username']) ?>" class="post__author">
                <?= avatar($post, 44) ?>
                <span>
                    <strong><?= e($post['name']) ?></strong>
                    <span class="text-secondary">@<?= e($post['username']) ?></span>
                </span>
            </a>
            <a href="<?= $url ?>" class="post__time text-secondary" title="<?= e(format_date($post['created_at'], true)) ?>">
                <?= e(time_ago($post['created_at'])) ?>
            </a>
            <?php if ($isMine): ?>
                <div class="dropdown ms-1">
                    <button class="btn btn-sm btn-icon" data-bs-toggle="dropdown" aria-label="Opciones de la publicación"><i class="bi bi-three-dots"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <form action="<?= $url ?>/delete" method="post" data-confirm="¿Eliminar esta publicación? No se puede deshacer.">
                                <?= csrf_field($csrf_token) ?>
                                <button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Eliminar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </header>

        <?php if ($post['body'] !== ''): ?>
            <div class="post__body<?= $full ? ' post__body--full' : '' ?>"><?= render_text($post['body']) ?></div>
        <?php endif; ?>

        <?php if ($post['image_path']): ?>
            <?php if ($full): ?>
                <img class="post__image" src="<?= e($post['image_path']) ?>" alt="Imagen de la publicación de <?= e($post['name']) ?>">
            <?php else: ?>
                <a href="<?= $url ?>"><img class="post__image" src="<?= e($post['image_path']) ?>" alt="Imagen de la publicación de <?= e($post['name']) ?>" loading="lazy"></a>
            <?php endif; ?>
        <?php endif; ?>

        <footer class="post__actions">
            <form action="<?= $url ?>/like" method="post" class="js-like">
                <?= csrf_field($csrf_token) ?>
                <button class="btn-action btn-like<?= $post['liked'] ? ' is-liked' : '' ?>" aria-pressed="<?= $post['liked'] ? 'true' : 'false' ?>" title="Me gusta">
                    <i class="bi <?= $post['liked'] ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                    <span class="js-count"><?= $post['like_count'] ?></span>
                </button>
            </form>
            <a class="btn-action" href="<?= $url ?>#comments" title="Comentarios">
                <i class="bi bi-chat"></i> <span><?= $post['comment_count'] ?></span>
            </a>
        </footer>
    </div>
</article>
