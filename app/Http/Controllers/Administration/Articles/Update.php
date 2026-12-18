<?php

namespace App\Http\Controllers\Administration\Articles;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;

class Update extends Controller
{
    public function __invoke(ArticleRequest $request, Article $article): RedirectResponse
    {
        $article->update($request->attributes_for($article));

        return to_route('administration.articles.edit', $article)->with('success', 'Ghidul a fost actualizat.');
    }
}
