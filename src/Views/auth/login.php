<?php
/** @var array $old @var string|null $error @var string $csrf_token */
$view->share('title', 'Entrar');
?>
<div class="auth-card card">
    <div class="card-body">
        <h1 class="h3">Entrar</h1>
        <p class="text-secondary">¿Aún no tienes cuenta? <a href="/register">Regístrate</a></p>

        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/login" novalidate>
            <?= csrf_field($csrf_token) ?>
            <div class="mb-3">
                <label class="form-label" for="identifier">Email o nombre de usuario</label>
                <input class="form-control form-control-lg" id="identifier" name="identifier" value="<?= e($old['identifier'] ?? '') ?>" autocomplete="username" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control form-control-lg" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-lg w-100">Entrar</button>
        </form>
        <p class="small text-secondary text-center mt-4 mb-0">Cuenta de prueba: <code>demo</code> / <code>Demo1234</code></p>
    </div>
</div>
