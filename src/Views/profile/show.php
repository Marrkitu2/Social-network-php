<?php
/** @var array $profile @var array $feed @var bool $is_me @var App\Core\View $view */
$view->share('title', $profile['name'] . ' (@' . $profile['username'] . ')');
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        <?= $view->partial('profile-header', get_defined_vars()) ?>
        <?php if ($is_me): ?>
            <?= $view->partial('composer') ?>
        <?php endif; ?>
        <?= $view->partial('feed', [
            'feed' => $feed,
            'empty' => $is_me ? 'Aún no has publicado nada. ¡Cuéntale algo al mundo!' : 'Esta persona todavía no ha publicado nada.',
        ]) ?>
    </div>
</div>
