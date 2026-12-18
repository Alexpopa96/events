<?php

namespace App\Http\Controllers\Administration\Articles;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;

class Store extends Controller
{
    public function __invoke(ArticleRequest $request): RedirectResponse
    {
        $article = Article::create($request->attributes_for());

        return to_route('administration.articles.edit', $article)->with('success', 'Ghidul a fost salvat.');
    }
}
