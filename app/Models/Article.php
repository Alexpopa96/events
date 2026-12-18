<?php

namespace App\Models;

use App\Support\Seo\Landing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Article extends Model
{
    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    protected $fillable = ['slug', 'title', 'excerpt', 'body', 'category_id', 'status', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Published and already due: a future date schedules the guide. */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::PUBLISHED)->where('published_at', '<=', now());
    }

    public function url(): string
    {
        return route('articles.show', $this->slug);
    }

    public function categoryUrl(): ?string
    {
        return $this->category?->is_active ? (new Landing($this->category))->url() : null;
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->body)) / 200));
    }

    /**
     * Sanitized body with an id on every h2 (anchor links), and the table of contents built from them.
     *
     * @return array{html: string, toc: array<int, array{id: string, title: string}>}
     */
    public function render(): array
    {
        $toc = [];

        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/s', function (array $match) use (&$toc) {
            $title = trim(strip_tags($match[1]));
            $id = Str::slug($title) ?: 'sectiunea-'.(count($toc) + 1);
            $toc[] = ['id' => $id, 'title' => $title];

            return "<h2 id=\"{$id}\">{$match[1]}</h2>";
        }, clean($this->body, 'article'));

        return ['html' => $html, 'toc' => $toc];
    }

    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'ghid';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
