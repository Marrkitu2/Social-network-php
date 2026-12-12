<?php
/**
 * Lista de publicaciones con paginación.
 * @var array{items: list<array>, has_more: bool, page: int} $feed
 * @var App\Core\View $view @var string $current_path
 * @var string $empty  mensaje si no hay publicaciones
 */
?>
<?php if ($feed['items'] === []): ?>
    <div class="card empty-card">
        <div class="card-body text-center">
            <i class="bi bi-chat-square-text"></i>
            <p class="mb-0"><?= $empty ?></p>
        </div>
    </div>
<?php endif; ?>

<?php foreach ($feed['items'] as $post): ?>
    <?= $view->partial('post', ['post' => $post]) ?>
<?php endforeach; ?>

<?php if ($feed['page'] > 1 || $feed['has_more']): ?>
    <nav class="d-flex justify-content-between my-3" aria-label="Paginación">
        <?php if ($feed['page'] > 1): ?>
            <a class="btn btn-outline-secondary" href="<?= e($current_path) ?>?page=<?= $feed['page'] - 1 ?>"><i class="bi bi-arrow-left me-1"></i>Más recientes</a>
        <?php else: ?><span></span><?php endif; ?>
        <?php if ($feed['has_more']): ?>
            <a class="btn btn-outline-secondary" href="<?= e($current_path) ?>?page=<?= $feed['page'] + 1 ?>">Más antiguas<i class="bi bi-arrow-right ms-1"></i></a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
