<?php

namespace App\Http\Controllers\Administration\Articles;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use Inertia\Inertia;
use Inertia\Response;

/** Create and edit share one screen. */
class Form extends Controller
{
    public function __invoke(?Article $article = null): Response
    {
        return Inertia::render('Administration/Articles/Form', [
            'article' => $article ? [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'excerpt' => $article->excerpt,
                'body' => $article->body,
                'category_id' => $article->category_id,
                'status' => $article->status,
                'published_at' => $article->published_at?->format('Y-m-d\TH:i'),
                'url' => $article->url(),
            ] : null,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
