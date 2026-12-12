<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class SearchController extends Controller
{
    public function index(Request $request): Response
    {
        $q = mb_substr($request->query('q'), 0, 50);

        // "#php" busca directamente el hashtag.
        if (str_starts_with($q, '#') && mb_strlen($q) > 2) {
            return Response::redirect('/tags/' . rawurlencode(mb_strtolower(mb_substr($q, 1))));
        }

        $term = ltrim($q, '@');
        return $this->render('search/index', [
            'q' => $q,
            'people' => $term !== '' ? $this->app->users->search($term, $this->userId()) : [],
        ]);
    }

    public function tag(Request $request): Response
    {
        $tag = mb_strtolower($request->params['tag'] ?? '');
        return $this->render('tags/show', [
            'tag' => $tag,
            'feed' => $this->app->posts->byTag($tag, $this->userId(), $request->page()),
            'trending' => $this->app->posts->trendingTags(),
        ]);
    }
}
