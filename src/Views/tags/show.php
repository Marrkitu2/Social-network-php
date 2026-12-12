<?php
/** @var string $tag @var array $feed @var array $trending @var App\Core\View $view */
$view->share('title', '#' . $tag);
?>
<div class="row g-4 justify-content-center">
    <div class="col-lg-6 col-md-8">
        <h1 class="feed-title"><span class="hashtag">#<?= e($tag) ?></span></h1>
        <?= $view->partial('feed', ['feed' => $feed, 'empty' => 'Nadie ha usado este hashtag todavía.']) ?>
    </div>
    <div class="col-lg-3 col-md-4">
        <?= $view->partial('sidebar', ['trending' => $trending]) ?>
    </div>
</div>
