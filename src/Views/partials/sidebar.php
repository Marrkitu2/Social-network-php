<?php
/** Columna derecha: a quién seguir y tendencias. @var array $suggestions @var array $trending @var App\Core\View $view */
$suggestions ??= [];
$trending ??= [];
?>
<aside class="sidebar">
    <?php if ($suggestions !== []): ?>
        <section class="card">
            <div class="card-body">
                <h2 class="sidebar__title">A quién seguir</h2>
                <?php foreach ($suggestions as $person): ?>
                    <?= $view->partial('user-row', ['person' => $person + ['is_following' => false], 'compact' => true]) ?>
                <?php endforeach; ?>
                <a href="/explore" class="small">Ver más gente</a>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($trending !== []): ?>
        <section class="card">
            <div class="card-body">
                <h2 class="sidebar__title">Tendencias de la semana</h2>
                <ol class="trending">
                    <?php foreach ($trending as $item): ?>
                        <li>
                            <a href="/tags/<?= e(rawurlencode($item['tag'])) ?>">#<?= e($item['tag']) ?></a>
                            <span class="text-secondary small"><?= plural($item['uses'], 'publicación', 'publicaciones') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
    <?php endif; ?>
</aside>
