<?php
/** @var array $post @var array $comments @var array $auth_user @var string $csrf_token @var App\Core\View $view */
$view->share('title', 'Publicación de ' . $post['name']);
$canModerate = (int) $post['user_id'] === (int) $auth_user['id'];
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        <a href="/" class="back-link js-back"><i class="bi bi-arrow-left me-1"></i>Volver</a>
        <?= $view->partial('post', ['post' => $post, 'full' => true]) ?>

        <section class="card comments" id="comments">
            <div class="card-body">
                <h2 class="h6 mb-3"><?= plural(count($comments), 'comentario', 'comentarios') ?></h2>

                <?php foreach ($comments as $comment): ?>
                    <div class="comment" id="comment-<?= (int) $comment['id'] ?>">
                        <a href="/u/<?= e($comment['username']) ?>"><?= avatar($comment, 36) ?></a>
                        <div class="comment__bubble">
                            <div class="comment__meta">
                                <a href="/u/<?= e($comment['username']) ?>"><strong><?= e($comment['name']) ?></strong></a>
                                <span class="text-secondary small"><?= e(time_ago($comment['created_at'])) ?></span>
                                <?php if ($canModerate || (int) $comment['user_id'] === (int) $auth_user['id']): ?>
                                    <form action="/comments/<?= (int) $comment['id'] ?>/delete" method="post" class="ms-auto" data-confirm="¿Eliminar este comentario?">
                                        <?= csrf_field($csrf_token) ?>
                                        <button class="btn btn-sm btn-icon" title="Eliminar comentario" aria-label="Eliminar comentario"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div><?= render_text($comment['body']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <form action="/posts/<?= $post['id'] ?>/comments" method="post" class="comment-form">
                    <?= csrf_field($csrf_token) ?>
                    <?= avatar($auth_user, 36) ?>
                    <label for="comment-body" class="visually-hidden">Escribe un comentario</label>
                    <input id="comment-body" name="body" class="form-control" placeholder="Escribe un comentario…" maxlength="500" required autocomplete="off">
                    <button class="btn btn-primary">Comentar</button>
                </form>
            </div>
        </section>
    </div>
</div>
