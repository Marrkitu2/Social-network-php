<?php
/** @var array|null $auth_user @var string $csrf_token @var string $current_path @var callable $unread_notifications @var string $app_name */
$active = static fn (string $path): string => $current_path === $path ? ' active' : '';
?>
<nav class="navbar navbar-expand-md site-nav sticky-top">
    <div class="container-xl">
        <a class="navbar-brand brand" href="/">
            <span class="brand__mark" aria-hidden="true"><i class="bi bi-chat-heart-fill"></i></span>
            <?= e($app_name) ?>
        </a>

        <?php if ($auth_user): ?>
            <form class="nav-search d-none d-md-flex" action="/search" method="get" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control" type="search" name="q" placeholder="Buscar personas o #temas" aria-label="Buscar">
            </form>

            <?php $unread = $unread_notifications(); ?>
            <ul class="navbar-nav nav-icons ms-auto flex-row align-items-center">
                <li class="nav-item">
                    <a class="nav-link<?= $active('/') ?>" href="/" title="Inicio"><i class="bi bi-house-door-fill"></i><span class="nav-label">Inicio</span></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $active('/explore') ?>" href="/explore" title="Explorar"><i class="bi bi-compass-fill"></i><span class="nav-label">Explorar</span></a>
                </li>
                <li class="nav-item d-md-none">
                    <a class="nav-link<?= $active('/search') ?>" href="/search" title="Buscar"><i class="bi bi-search"></i></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link position-relative<?= $active('/notifications') ?>" href="/notifications" title="Notificaciones">
                        <i class="bi bi-bell-fill"></i><span class="nav-label">Avisos</span>
                        <?php if ($unread > 0): ?>
                            <span class="badge rounded-pill notif-badge"><?= $unread > 99 ? '99+' : $unread ?><span class="visually-hidden"> sin leer</span></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item dropdown ms-1">
                    <button class="btn nav-avatar dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menú de usuario">
                        <?= avatar($auth_user, 34) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="dropdown-header">
                            <strong><?= e($auth_user['name']) ?></strong><br>
                            <span class="text-secondary">@<?= e($auth_user['username']) ?></span>
                        </li>
                        <li><a class="dropdown-item" href="/u/<?= e($auth_user['username']) ?>"><i class="bi bi-person me-2"></i>Mi perfil</a></li>
                        <li><a class="dropdown-item" href="/settings"><i class="bi bi-gear me-2"></i>Ajustes</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="/logout" method="post">
                                <?= csrf_field($csrf_token) ?>
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        <?php else: ?>
            <div class="ms-auto d-flex gap-2">
                <a class="btn btn-outline-primary" href="/login">Entrar</a>
                <a class="btn btn-primary" href="/register">Crear cuenta</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
