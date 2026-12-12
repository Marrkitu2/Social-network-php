<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class LikeController extends Controller
{
    /**
     * Da o quita "me gusta". Desde app.js responde JSON (sin recargar la
     * página); sin JavaScript, el formulario funciona igual y redirige.
     */
    public function toggle(Request $request): Response
    {
        $postId = $this->intParam($request, 'id');
        $me = $this->userId();
        $post = $this->app->posts->find($postId, $me) ?? throw HttpException::notFound();

        $liked = $this->app->likes->toggle($me, $postId);
        if ($liked) {
            $this->app->notifications->notify($post['user_id'], $me, 'like', $postId);
        } else {
            $this->app->notifications->retract($post['user_id'], $me, 'like', $postId);
        }

        if ($request->wantsJson()) {
            return Response::json(['liked' => $liked, 'count' => $this->app->likes->count($postId)]);
        }
        return Response::redirect($this->back($request) . '#post-' . $postId);
    }
}
