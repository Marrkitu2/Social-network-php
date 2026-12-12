<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;

final class PostController extends Controller
{
    public const MAX_LENGTH = 1000;

    public function store(Request $request): Response
    {
        $body = $request->input('body');
        $file = $request->file('image');
        $back = $this->back($request);

        if ($body === '' && $file === null) {
            return $this->redirect($back, 'danger', 'Escribe algo o añade una imagen.');
        }
        if (mb_strlen($body) > self::MAX_LENGTH) {
            return $this->redirect($back, 'danger', 'La publicación no puede superar los ' . self::MAX_LENGTH . ' caracteres.');
        }

        $imagePath = null;
        if ($file !== null) {
            try {
                $imagePath = $this->app->uploader->store($file, 'posts');
            } catch (ValidationException $e) {
                return $this->redirect($back, 'danger', $e->getMessage());
            }
        }

        $this->app->posts->create($this->userId(), $body, $imagePath);
        return $this->redirect($back, 'success', 'Publicado.');
    }

    public function show(Request $request): Response
    {
        $post = $this->app->posts->find($this->intParam($request, 'id'), $this->userId())
            ?? throw HttpException::notFound('Esta publicación no existe o se ha eliminado.');

        return $this->render('posts/show', [
            'post' => $post,
            'comments' => $this->app->comments->forPost($post['id']),
        ]);
    }

    public function destroy(Request $request): Response
    {
        $post = $this->app->posts->find($this->intParam($request, 'id'), $this->userId())
            ?? throw HttpException::notFound();
        if ($post['user_id'] !== $this->userId()) {
            throw HttpException::forbidden('Solo puedes eliminar tus propias publicaciones.');
        }

        $this->app->posts->delete($post['id']);
        $this->app->uploader->delete($post['image_path']);

        // Si se borra desde la propia página de la publicación, no se puede volver a ella.
        $back = $this->back($request);
        if ($back === '/posts/' . $post['id']) {
            $back = '/u/' . $post['username'];
        }
        return $this->redirect($back, 'info', 'Publicación eliminada.');
    }
}
