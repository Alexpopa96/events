<?php

namespace App\Http\Controllers\Articles;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\Seo\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    public function __invoke(Request $request): Response
    {
        $articles = Article::published()
            ->with('category:id,name')
            ->latest('published_at')
            ->paginate(12)
            ->through(fn (Article $article) => [
                'title' => $article->title,
                'excerpt' => $article->excerpt,
                'url' => $article->url(),
                'category' => $article->category?->name,
                'date' => $article->published_at->translatedFormat('j F Y'),
                'minutes' => $article->readingMinutes(),
            ]);

        return Inertia::render('Articles/Index', [
            'articles' => $articles,
            'seo' => Seo::make(
                'Ghiduri pentru nunți, botezuri și evenimente',
                'Sfaturi practice, bugete și checklist-uri pentru organizarea nunții, botezului sau a oricărui eveniment: cum alegi fotograful, DJ-ul, locația și cât costă.',
                route('articles.index'),
            )
                ->forIndexPage($request)
                ->breadcrumbs([
                    ['name' => 'Acasă', 'url' => route('home')],
                    ['name' => 'Ghiduri', 'url' => route('articles.index')],
                ])
                ->toArray(),
        ]);
    }
}
