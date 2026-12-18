<?php

namespace App\Http\Controllers\Administration\Articles;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Administration/Articles/Index', [
            'articles' => Article::query()
                ->with('category:id,name')
                ->latest('updated_at')
                ->get()
                ->map(fn (Article $article) => [
                    'id' => $article->id,
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'status' => $article->status,
                    'scheduled' => $article->status === Article::PUBLISHED && $article->published_at->isFuture(),
                    'category' => $article->category?->name,
                    'published_at' => $article->published_at?->format('d.m.Y H:i'),
                    'url' => $article->url(),
                ]),
        ]);
    }
}
