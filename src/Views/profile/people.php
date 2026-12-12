<?php
/** @var array $profile @var array $people @var string $tab @var App\Core\View $view */
$view->share('title', ($tab === 'followers' ? 'Seguidores de ' : 'Personas a las que sigue ') . $profile['name']);
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        <?= $view->partial('profile-header', get_defined_vars()) ?>
        <section class="card">
            <div class="card-body">
                <?php if ($people === []): ?>
                    <p class="text-secondary text-center my-3">
                        <?= $tab === 'followers' ? 'Todavía no tiene seguidores.' : 'Todavía no sigue a nadie.' ?>
                    </p>
                <?php endif; ?>
                <?php foreach ($people as $person): ?>
                    <?= $view->partial('user-row', ['person' => $person]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</div>
