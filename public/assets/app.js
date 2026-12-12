/*
 * Conecta · interacciones en el navegador (JavaScript sin librerías).
 *
 * Mejora progresiva: todos los formularios funcionan sin JavaScript. Si está
 * disponible, los "me gusta" y "seguir" se envían con fetch() y la página no
 * se recarga.
 */
(() => {
  'use strict';

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

  async function postJson(url) {
    const response = await fetch(url, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-Token': csrfToken },
      credentials: 'same-origin',
    });
    if (response.status === 401) {
      window.location.href = '/login';
      return null;
    }
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return response.json();
  }

  // ---------- Me gusta ----------
  document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form.js-like');
    if (!form) return;
    event.preventDefault();

    const button = form.querySelector('.btn-like');
    const icon = button.querySelector('i');
    const count = button.querySelector('.js-count');
    button.disabled = true;
    try {
      const data = await postJson(form.action);
      if (!data) return;
      button.classList.toggle('is-liked', data.liked);
      button.setAttribute('aria-pressed', String(data.liked));
      icon.className = data.liked ? 'bi bi-heart-fill' : 'bi bi-heart';
      count.textContent = data.count;
      if (data.liked) {
        button.classList.remove('pop');
        void button.offsetWidth; // reinicia la animación
        button.classList.add('pop');
      }
    } catch {
      form.submit(); // si algo falla, envío normal
    } finally {
      button.disabled = false;
    }
  });

  // ---------- Seguir / dejar de seguir ----------
  document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form.js-follow');
    if (!form) return;
    event.preventDefault();

    const button = form.querySelector('.btn-follow');
    button.disabled = true;
    try {
      const data = await postJson(form.action);
      if (!data) return;
      button.textContent = data.following ? button.dataset.followingLabel : button.dataset.followLabel;
      button.classList.toggle('btn-primary', !data.following);
      button.classList.toggle('btn-outline-secondary', data.following);
      button.classList.toggle('is-following', data.following);
      const counter = form.dataset.followersTarget && document.querySelector(form.dataset.followersTarget);
      if (counter) counter.textContent = data.followers;
    } catch {
      form.submit();
    } finally {
      button.disabled = false;
    }
  });

  // "Siguiendo" -> "Dejar de seguir" al pasar el ratón
  document.addEventListener('mouseover', (event) => {
    const button = event.target.closest('.btn-follow.is-following');
    if (button) button.textContent = 'Dejar de seguir';
  });
  document.addEventListener('mouseout', (event) => {
    const button = event.target.closest('.btn-follow.is-following');
    if (button) button.textContent = button.dataset.followingLabel;
  });

  // ---------- Confirmar antes de borrar ----------
  document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) event.preventDefault();
  });

  // ---------- Contadores de caracteres ----------
  document.querySelectorAll('[data-counter]').forEach((field) => {
    const output = document.getElementById(field.dataset.counter);
    const max = Number(field.getAttribute('maxlength'));
    const update = () => {
      output.textContent = `${field.value.length} / ${max}`;
      output.classList.toggle('text-danger', field.value.length > max * 0.9);
    };
    field.addEventListener('input', update);
    update();
  });

  // ---------- Vista previa de la imagen antes de publicar ----------
  document.querySelectorAll('.composer').forEach((composer) => {
    const input = composer.querySelector('.composer__file');
    const preview = composer.querySelector('.composer__preview');
    const image = preview.querySelector('img');
    const text = composer.querySelector('.composer__text');

    input.addEventListener('change', () => {
      const file = input.files[0];
      if (!file) return;
      if (file.size > 5 * 1024 * 1024) {
        window.alert('La imagen es demasiado grande (máximo 5 MB).');
        input.value = '';
        return;
      }
      image.src = URL.createObjectURL(file);
      preview.hidden = false;
    });
    preview.querySelector('.composer__remove').addEventListener('click', () => {
      input.value = '';
      preview.hidden = true;
      URL.revokeObjectURL(image.src);
    });
    // El cuadro de texto crece con el contenido.
    text.addEventListener('input', () => {
      text.style.height = 'auto';
      text.style.height = `${text.scrollHeight}px`;
    });
  });

  // ---------- Vista previa del avatar en ajustes ----------
  document.querySelector('.js-avatar-input')?.addEventListener('change', (event) => {
    const file = event.target.files[0];
    const preview = document.querySelector('.avatar-edit__preview');
    if (!file || !preview) return;
    const img = document.createElement('img');
    img.className = 'avatar';
    img.width = 88;
    img.height = 88;
    img.alt = 'Nueva foto de perfil';
    img.src = URL.createObjectURL(file);
    preview.replaceChildren(img);
  });

  // ---------- Volver atrás ----------
  document.querySelector('.js-back')?.addEventListener('click', (event) => {
    if (window.history.length > 1 && document.referrer.startsWith(window.location.origin)) {
      event.preventDefault();
      window.history.back();
    }
  });

  // Los avisos de éxito desaparecen solos.
  document.querySelectorAll('.flash.alert-success, .flash.alert-info').forEach((alert) => {
    setTimeout(() => window.bootstrap?.Alert.getOrCreateInstance(alert).close(), 5000);
  });
})();
