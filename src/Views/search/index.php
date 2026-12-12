<?php
/** @var string $q @var array $people @var App\Core\View $view */
$view->share('title', $q !== '' ? "Buscar «{$q}»" : 'Buscar');
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        <h1 class="feed-title"><i class="bi bi-search me-2"></i>Buscar</h1>
        <form action="/search" method="get" class="mb-4" role="search">
            <div class="input-group input-group-lg">
                <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Nombre, @usuario o #tema" aria-label="Buscar" autofocus>
                <button class="btn btn-primary px-4">Buscar</button>
            </div>
        </form>

        <?php if ($q !== ''): ?>
            <section class="card">
                <div class="card-body">
                    <h2 class="h6 text-secondary mb-3"><?= plural(count($people), 'persona encontrada', 'personas encontradas') ?></h2>
                    <?php foreach ($people as $person): ?>
                        <?= $view->partial('user-row', ['person' => $person]) ?>
                    <?php endforeach; ?>
                    <?php if ($people === []): ?>
                        <p class="text-secondary mb-0">Nadie coincide con «<?= e($q) ?>». Para buscar un tema, empieza por <strong>#</strong>.</p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
