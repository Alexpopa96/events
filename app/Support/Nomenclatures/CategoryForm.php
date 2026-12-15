<?php

namespace App\Support\Nomenclatures;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Validates the admin's add / edit form for a category. */
class CategoryForm
{
    public static function validate(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:/\pL/u'],
            'description' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ]);

        $data['name'] = Str::squish($data['name']);
        $data['position'] ??= $category?->position ?? (int) Category::max('position') + 1;

        $slug = Str::slug($data['name']);
        $existing = Category::when($category, fn ($query) => $query->whereKeyNot($category->id))
            ->get()
            ->first(fn (Category $other) => $other->slug === $slug || Str::slug($other->name) === $slug);

        // A rejected proposal with the same name is brought back by Store.
        if ($existing && ($category || $existing->approval_status !== Category::REJECTED)) {
            throw ValidationException::withMessages(['name' => $existing->approval_status === Category::PENDING
                ? 'Numele este deja propus și așteaptă aprobare.'
                : 'Există deja o categorie cu acest nume.']);
        }

        return $data;
    }
}
