<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class FollowController extends Controller
{
    public function toggle(Request $request): Response
    {
        $target = $this->app->users->findByUsername($request->params['username'] ?? '')
            ?? throw HttpException::notFound('Este usuario no existe.');
        $me = $this->userId();
        $targetId = (int) $target['id'];

        if ($targetId === $me) {
            throw new HttpException(422, 'No puedes seguirte a ti mismo.');
        }

        $following = $this->app->follows->toggle($me, $targetId);
        if ($following) {
            $this->app->notifications->notify($targetId, $me, 'follow');
        } else {
            $this->app->notifications->retract($targetId, $me, 'follow');
        }

        if ($request->wantsJson()) {
            return Response::json([
                'following' => $following,
                'followers' => $this->app->users->stats($targetId)['followers'],
            ]);
        }
        return Response::redirect($this->back($request, '/u/' . $target['username']));
    }
}
