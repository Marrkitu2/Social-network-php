<?php
/** @var array $old @var array $errors @var string $csrf_token */
$view->share('title', 'Crear cuenta');
$field = static function (string $name, string $label, string $type = 'text', string $extra = '', string $help = '') use ($old, $errors): string {
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    $value = $type === 'password' ? '' : ' value="' . e($old[$name] ?? '') . '"';
    $html = '<div class="mb-3"><label class="form-label" for="' . $name . '">' . $label . '</label>'
        . '<input class="form-control' . $invalid . '" id="' . $name . '" name="' . $name . '" type="' . $type . '"' . $value . ' ' . $extra . '>';
    if (isset($errors[$name])) {
        $html .= '<div class="invalid-feedback">' . e($errors[$name]) . '</div>';
    } elseif ($help !== '') {
        $html .= '<div class="form-text">' . $help . '</div>';
    }
    return $html . '</div>';
};
?>
<div class="auth-card card">
    <div class="card-body">
        <h1 class="h3">Crear cuenta</h1>
        <p class="text-secondary">¿Ya tienes una? <a href="/login">Entra</a></p>

        <form method="post" action="/register" novalidate>
            <?= csrf_field($csrf_token) ?>
            <?= $field('name', 'Nombre', 'text', 'autocomplete="name" maxlength="60" required autofocus') ?>
            <?= $field('username', 'Nombre de usuario', 'text', 'autocomplete="username" maxlength="20" required', 'Entre 3 y 20 caracteres: letras, números y _') ?>
            <?= $field('email', 'Email', 'email', 'autocomplete="email" required') ?>
            <?= $field('password', 'Contraseña', 'password', 'autocomplete="new-password" required', 'Mínimo 8 caracteres, con al menos una letra y un número') ?>
            <?= $field('password_confirmation', 'Repite la contraseña', 'password', 'autocomplete="new-password" required') ?>
            <button class="btn btn-primary btn-lg w-100 mt-2">Crear cuenta</button>
        </form>
    </div>
</div>
