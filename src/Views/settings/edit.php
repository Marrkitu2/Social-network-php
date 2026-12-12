<?php
/** @var array $old @var array $errors @var array $password_errors @var array $auth_user @var string $csrf_token @var App\Core\View $view */
$view->share('title', 'Ajustes');
$invalid = static fn (array $errs, string $f): string => isset($errs[$f]) ? ' is-invalid' : '';
$feedback = static fn (array $errs, string $f): string => isset($errs[$f]) ? '<div class="invalid-feedback">' . e($errs[$f]) . '</div>' : '';
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        <h1 class="feed-title"><i class="bi bi-gear me-2"></i>Ajustes</h1>

        <form class="card mb-4" action="/settings" method="post" enctype="multipart/form-data" novalidate>
            <?= csrf_field($csrf_token) ?>
            <div class="card-body">
                <h2 class="h5 mb-3">Perfil público</h2>

                <div class="avatar-edit mb-4">
                    <div class="avatar-edit__preview"><?= avatar($auth_user, 88) ?></div>
                    <div>
                        <label class="btn btn-outline-primary btn-sm mb-1">
                            <i class="bi bi-camera me-1"></i>Cambiar foto
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" class="visually-hidden js-avatar-input">
                        </label>
                        <div class="form-text">JPG, PNG, GIF o WEBP de hasta 5 MB. Se recorta en cuadrado.</div>
                        <?php if (isset($errors['avatar'])): ?><div class="text-danger small"><?= e($errors['avatar']) ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="name">Nombre</label>
                        <input class="form-control<?= $invalid($errors, 'name') ?>" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="60" required>
                        <?= $feedback($errors, 'name') ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control<?= $invalid($errors, 'email') ?>" id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required>
                        <?= $feedback($errors, 'email') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="bio">Biografía</label>
                        <textarea class="form-control<?= $invalid($errors, 'bio') ?>" id="bio" name="bio" rows="3" maxlength="300" data-counter="bio-count"><?= e($old['bio'] ?? '') ?></textarea>
                        <div class="form-text text-end" id="bio-count"></div>
                        <?= $feedback($errors, 'bio') ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="location">Ubicación</label>
                        <input class="form-control<?= $invalid($errors, 'location') ?>" id="location" name="location" value="<?= e($old['location'] ?? '') ?>" maxlength="60">
                        <?= $feedback($errors, 'location') ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="website">Web</label>
                        <input class="form-control<?= $invalid($errors, 'website') ?>" id="website" name="website" type="url" value="<?= e($old['website'] ?? '') ?>" placeholder="https://">
                        <?= $feedback($errors, 'website') ?>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <span class="text-secondary small">Tu usuario es <strong>@<?= e($auth_user['username']) ?></strong> y no se puede cambiar.</span>
                    <button class="btn btn-primary px-4">Guardar cambios</button>
                </div>
            </div>
        </form>

        <?php if (!empty($auth_user['avatar_path'])): ?>
            <form action="/settings/avatar/delete" method="post" class="mb-4 text-end" data-confirm="¿Quitar tu foto de perfil?">
                <?= csrf_field($csrf_token) ?>
                <button class="btn btn-link text-danger btn-sm">Quitar foto de perfil</button>
            </form>
        <?php endif; ?>

        <form class="card" action="/settings/password" method="post" novalidate>
            <?= csrf_field($csrf_token) ?>
            <div class="card-body">
                <h2 class="h5 mb-3">Cambiar contraseña</h2>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="current_password">Contraseña actual</label>
                        <input class="form-control<?= $invalid($password_errors, 'current_password') ?>" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                        <?= $feedback($password_errors, 'current_password') ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="new_password">Nueva contraseña</label>
                        <input class="form-control<?= $invalid($password_errors, 'password') ?>" id="new_password" name="password" type="password" autocomplete="new-password" required>
                        <?= $feedback($password_errors, 'password') ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="password_confirmation">Repite la nueva contraseña</label>
                        <input class="form-control<?= $invalid($password_errors, 'password_confirmation') ?>" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                        <?= $feedback($password_errors, 'password_confirmation') ?>
                    </div>
                </div>
                <div class="text-end mt-4"><button class="btn btn-outline-primary px-4">Cambiar contraseña</button></div>
            </div>
        </form>
    </div>
</div>
