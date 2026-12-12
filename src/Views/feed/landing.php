<?php /** Portada para visitantes. @var string $app_name */ ?>
<section class="landing">
    <div class="landing__text">
        <span class="landing__eyebrow"><i class="bi bi-stars me-1"></i>Red social de ejemplo en PHP</span>
        <h1>Comparte lo que estás construyendo.</h1>
        <p class="lead">Publica avances con fotos, sigue a otros desarrolladores, comenta y descubre de qué se habla con los #hashtags.</p>
        <div class="d-flex flex-wrap gap-2">
            <a href="/register" class="btn btn-primary btn-lg px-4">Crear cuenta gratis</a>
            <a href="/login" class="btn btn-outline-primary btn-lg px-4">Ya tengo cuenta</a>
        </div>
        <p class="small text-secondary mt-3 mb-0">
            ¿Solo quieres curiosear? Entra con el usuario <code>demo</code> y la contraseña <code>Demo1234</code>.
        </p>
    </div>
    <div class="landing__art" aria-hidden="true">
        <div class="mock-post mock-post--1">
            <span class="avatar avatar--initial" style="--size:40px;--hue:262">L</span>
            <div><strong>Lucía Romero</strong><p>Por fin he terminado el rediseño del portfolio 🎉 <span class="hashtag">#css</span></p></div>
            <span class="mock-like"><i class="bi bi-heart-fill"></i> 24</span>
        </div>
        <div class="mock-post mock-post--2">
            <span class="avatar avatar--initial" style="--size:40px;--hue:190">P</span>
            <div><strong>Pablo Ruiz</strong><p>Sentencias preparadas siempre. <span class="hashtag">#php</span> <span class="hashtag">#seguridad</span></p></div>
            <span class="mock-like"><i class="bi bi-heart-fill"></i> 51</span>
        </div>
        <div class="mock-post mock-post--3">
            <span class="avatar avatar--initial" style="--size:40px;--hue:330">S</span>
            <div><strong>Sara Méndez</strong> <span class="text-secondary">empezó a seguirte</span></div>
        </div>
    </div>
</section>

<section class="features">
    <div><i class="bi bi-images"></i><h2>Publicaciones con imágenes</h2><p>Sube fotos que se optimizan y se limpian de metadatos automáticamente.</p></div>
    <div><i class="bi bi-people"></i><h2>Sigue a quien te interese</h2><p>Tu inicio muestra lo que publica la gente a la que sigues.</p></div>
    <div><i class="bi bi-bell"></i><h2>Notificaciones</h2><p>Entérate de quién te sigue, comenta o le gusta lo que publicas.</p></div>
    <div><i class="bi bi-shield-lock"></i><h2>Segura por diseño</h2><p>Protección CSRF y XSS, contraseñas cifradas y límite de intentos.</p></div>
</section>
