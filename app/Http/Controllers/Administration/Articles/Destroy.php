<?php

namespace App\Http\Controllers\Administration\Articles;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;

class Destroy extends Controller
{
    public function __invoke(Article $article): RedirectResponse
    {
        $article->delete();

        return to_route('administration.articles.index')->with('success', 'Ghidul a fost șters.');
    }
}
