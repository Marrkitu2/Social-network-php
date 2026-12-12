<?php /** @var array $auth_user @var string $csrf_token */ ?>
<form class="card composer" action="/posts" method="post" enctype="multipart/form-data">
    <?= csrf_field($csrf_token) ?>
    <div class="card-body">
        <div class="d-flex gap-3">
            <?= avatar($auth_user, 44) ?>
            <div class="flex-grow-1">
                <label for="composer-body" class="visually-hidden">¿Qué estás pensando?</label>
                <textarea id="composer-body" name="body" class="form-control composer__text" rows="2" maxlength="1000"
                          placeholder="¿Qué estás pensando, <?= e(explode(' ', $auth_user['name'])[0]) ?>?" data-counter="composer-count"></textarea>
                <div class="composer__preview" hidden>
                    <img alt="Vista previa de la imagen">
                    <button type="button" class="btn btn-sm btn-dark composer__remove" aria-label="Quitar imagen"><i class="bi bi-x-lg"></i></button>
                </div>
            </div>
        </div>
        <div class="composer__bar">
            <label class="btn btn-icon" title="Añadir imagen">
                <i class="bi bi-image"></i>
                <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="visually-hidden composer__file">
            </label>
            <span class="text-secondary small ms-auto" id="composer-count">0 / 1000</span>
            <button class="btn btn-primary px-4">Publicar</button>
        </div>
    </div>
</form>
