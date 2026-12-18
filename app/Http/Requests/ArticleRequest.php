<?php

namespace App\Http\Requests;

use App\Models\Article;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage platform settings') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('articles', 'slug')->ignore($this->route('article'))],
            'excerpt' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'min:50'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'status' => ['required', Rule::in([Article::DRAFT, Article::PUBLISHED])],
            'published_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Adresa poate conține doar litere mici, cifre și cratime.',
            'slug.unique' => 'Există deja un ghid cu această adresă.',
            'body.min' => 'Conținutul este prea scurt.',
        ];
    }

    /** Attributes ready to save; a published guide with no date goes live now. */
    public function attributes_for(?Article $article = null): array
    {
        $data = $this->validated();

        $data['slug'] = filled($data['slug'] ?? null) ? $data['slug'] : ($article?->slug ?? Article::uniqueSlug($data['title']));
        $data['body'] = clean($data['body'], 'article');
        $data['published_at'] = $data['status'] === Article::PUBLISHED
            ? ($data['published_at'] ?? $article?->published_at ?? now())
            : null;

        return $data;
    }
}
