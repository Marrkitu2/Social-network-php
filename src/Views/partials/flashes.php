<?php
/** @var list<array{type: string, message: string}> $flashes */
$icons = ['success' => 'check-circle-fill', 'danger' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill', 'warning' => 'exclamation-circle-fill'];
?>
<?php foreach ($flashes as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show flash" role="alert">
        <i class="bi bi-<?= $icons[$flash['type']] ?? 'info-circle-fill' ?> me-2"></i><?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endforeach; ?>
