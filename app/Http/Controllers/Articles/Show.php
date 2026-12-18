<?php

namespace App\Http\Controllers\Articles;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\Seo\Seo;
use Inertia\Inertia;
use Inertia\Response;

class Show extends Controller
{
    public function __invoke(Article $article): Response
    {
        abort_unless(Article::published()->whereKey($article->id)->exists(), 404);

        $article->load('category:id,name,slug,is_active');
        $rendered = $article->render();

        $related = Article::published()
            ->whereKeyNot($article->id)
            ->when($article->category_id, fn ($q) => $q->orderByRaw('category_id = ? desc', [$article->category_id]))
            ->latest('published_at')
            ->limit(3)
            ->get(['id', 'slug', 'title', 'excerpt'])
            ->map(fn (Article $other) => ['title' => $other->title, 'excerpt' => $other->excerpt, 'url' => $other->url()]);

        return Inertia::render('Articles/Show', [
            'article' => [
                'title' => $article->title,
                'excerpt' => $article->excerpt,
                'html' => $rendered['html'],
                'toc' => $rendered['toc'],
                'date' => $article->published_at->translatedFormat('j F Y'),
                'updated' => $article->updated_at->gt($article->published_at->addDay()) ? $article->updated_at->translatedFormat('j F Y') : null,
                'minutes' => $article->readingMinutes(),
            ],
            'category' => $article->categoryUrl() ? ['name' => $article->category->name, 'url' => $article->categoryUrl()] : null,
            'related' => $related,
            'seo' => $this->seo($article)->toArray(),
        ]);
    }

    private function seo(Article $article): Seo
    {
        return Seo::make($article->title, $article->excerpt, $article->url())
            ->type('article')
            ->breadcrumbs([
                ['name' => 'Acasă', 'url' => route('home')],
                ['name' => 'Ghiduri', 'url' => route('articles.index')],
                ['name' => $article->title, 'url' => $article->url()],
            ])
            ->jsonLd([
                '@type' => 'Article',
                'headline' => $article->title,
                'description' => $article->excerpt,
                'inLanguage' => 'ro-RO',
                'datePublished' => $article->published_at->toAtomString(),
                'dateModified' => $article->updated_at->toAtomString(),
                'mainEntityOfPage' => $article->url(),
                'author' => ['@type' => 'Organization', 'name' => Seo::BRAND, 'url' => route('home')],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => Seo::BRAND,
                    'logo' => ['@type' => 'ImageObject', 'url' => url('/icons/icon-512.png')],
                ],
                'image' => url('/icons/og-default.png'),
            ]);
    }
}
