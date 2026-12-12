<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class FeedController extends Controller
{
    /** Portada para visitantes o feed para usuarios con sesión. */
    public function home(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return $this->render('feed/landing');
        }

        $me = $this->userId();
        $feed = $this->app->posts->feed($me, $request->page());

        return $this->render('feed/home', [
            'feed' => $feed,
            'suggestions' => $this->app->users->suggestions($me),
            'trending' => $this->app->posts->trendingTags(),
            'stats' => $this->app->users->stats($me),
        ]);
    }

    public function explore(Request $request): Response
    {
        $me = $this->userId();
        return $this->render('feed/explore', [
            'feed' => $this->app->posts->latest($me, $request->page()),
            'suggestions' => $this->app->users->suggestions($me, 8),
            'trending' => $this->app->posts->trendingTags(),
        ]);
    }
}
