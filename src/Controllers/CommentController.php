<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class CommentController extends Controller
{
    public const MAX_LENGTH = 500;

    public function store(Request $request): Response
    {
        $postId = $this->intParam($request, 'id');
        $post = $this->app->posts->find($postId, $this->userId()) ?? throw HttpException::notFound();
        $body = $request->input('body');

        if ($body === '' || mb_strlen($body) > self::MAX_LENGTH) {
            return $this->redirect('/posts/' . $postId, 'danger', 'El comentario debe tener entre 1 y ' . self::MAX_LENGTH . ' caracteres.');
        }

        $commentId = $this->app->comments->create($postId, $this->userId(), $body);
        $this->app->notifications->notify($post['user_id'], $this->userId(), 'comment', $postId);

        return Response::redirect('/posts/' . $postId . '#comment-' . $commentId);
    }

    public function destroy(Request $request): Response
    {
        $comment = $this->app->comments->find($this->intParam($request, 'id')) ?? throw HttpException::notFound();

        // Puede borrarlo quien lo escribió o el autor de la publicación.
        $me = $this->userId();
        if ((int) $comment['user_id'] !== $me && (int) $comment['post_user_id'] !== $me) {
            throw HttpException::forbidden('No puedes eliminar este comentario.');
        }

        $this->app->comments->delete((int) $comment['id']);
        return $this->redirect('/posts/' . $comment['post_id'], 'info', 'Comentario eliminado.');
    }
}
