<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class ProfileController extends Controller
{
    /** @return array<string, mixed> */
    private function profile(Request $request): array
    {
        $user = $this->app->users->findByUsername($request->params['username'] ?? '')
            ?? throw HttpException::notFound('Este usuario no existe.');
        $user['id'] = (int) $user['id'];
        return $user;
    }

    /** @param array<string, mixed> $user */
    private function header(array $user): array
    {
        $me = $this->userId();
        return [
            'profile' => $user,
            'stats' => $this->app->users->stats($user['id']),
            'is_me' => $user['id'] === $me,
            'is_following' => $this->app->follows->isFollowing($me, $user['id']),
            'follows_me' => $this->app->follows->isFollowing($user['id'], $me),
        ];
    }

    public function show(Request $request): Response
    {
        $user = $this->profile($request);
        return $this->render('profile/show', $this->header($user) + [
            'feed' => $this->app->posts->byUser($user['id'], $this->userId(), $request->page()),
        ]);
    }

    public function followers(Request $request): Response
    {
        $user = $this->profile($request);
        return $this->render('profile/people', $this->header($user) + [
            'tab' => 'followers',
            'people' => $this->app->follows->followers($user['id'], $this->userId()),
        ]);
    }

    public function following(Request $request): Response
    {
        $user = $this->profile($request);
        return $this->render('profile/people', $this->header($user) + [
            'tab' => 'following',
            'people' => $this->app->follows->following($user['id'], $this->userId()),
        ]);
    }
}
