<?php

namespace App\Support\Listings;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\NewCategoryProposed;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * What a provider may put in a listing's category field: a public category,
 * or a new one they propose, which stays hidden until an admin approves it.
 */
class CategoryChoice
{
    /** Categories offered in the listing form: the public ones, the provider's pending proposals and the current one. */
    public static function options(ProviderProfile $profile, ?int $currentId = null): Collection
    {
        return Category::selectableBy($profile, $currentId)
            ->orderBy('position')
            ->get(['id', 'name', 'slug', 'parent_id', 'approval_status']);
    }

    public static function rules(ProviderProfile $profile, ?int $currentId = null): array
    {
        return [
            'category_id' => [
                'nullable', 'required_without:new_category', 'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($profile, $currentId) {
                    if (! Category::selectableBy($profile, $currentId)->whereKey($value)->exists()) {
                        $fail('Categoria aleasă nu este disponibilă.');
                    }
                },
            ],
            'new_category' => ['nullable', 'string', 'min:3', 'max:60', 'regex:/\pL/u'],
        ];
    }

    /** Replaces the `new_category` text with the id of the matching or newly proposed category. */
    public static function apply(array $data, ProviderProfile $profile): array
    {
        $name = Str::squish($data['new_category'] ?? '');
        unset($data['new_category']);

        if ($name === '') {
            return $data;
        }

        $category = Category::where('slug', Str::slug($name))->first();

        if ($category && ! $category->is_active && $category->approval_status !== Category::PENDING) {
            throw ValidationException::withMessages([
                'new_category' => "Categoria „{$category->name}” nu este disponibilă. Alege una din listă.",
            ]);
        }

        if (! $category) {
            $category = Category::create([
                'name' => Str::ucfirst($name),
                'slug' => Str::slug($name),
                'position' => (int) Category::max('position') + 1,
                'is_active' => false,
                'approval_status' => Category::PENDING,
                'proposed_by_provider_id' => $profile->id,
            ]);

            User::role('admin')->get()->each->notify(new NewCategoryProposed($category, $profile));
        }

        return [...$data, 'category_id' => $category->id];
    }
}
