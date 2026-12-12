<?php
/** @var array $feed @var array $suggestions @var array $trending @var App\Core\View $view */
$view->share('title', 'Explorar');
?>
<div class="row g-4 justify-content-center">
    <div class="col-lg-6 col-md-8">
        <h1 class="feed-title"><i class="bi bi-compass me-2"></i>Explorar</h1>
        <p class="text-secondary">Lo último que se ha publicado en la red, de toda la gente.</p>
        <?= $view->partial('feed', ['feed' => $feed, 'empty' => 'Todavía no hay publicaciones. ¡Sé la primera persona en publicar!']) ?>
    </div>
    <div class="col-lg-3 col-md-4">
        <?= $view->partial('sidebar', ['suggestions' => $suggestions, 'trending' => $trending]) ?>
    </div>
</div>
