<?php

namespace App\Http\Controllers\Administration\Nomenclatures\Categories;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;

class Destroy extends Controller
{
    public function __invoke(Category $category): RedirectResponse
    {
        abort_unless($category->approval_status === Category::APPROVED, 404);
        abort_if(
            $category->listings()->exists() || $category->quoteRequests()->exists() || $category->children()->exists(),
            409,
            'Categoria este folosită și nu poate fi ștearsă. O poți dezactiva.',
        );

        $category->delete();

        return back()->with('success', ['message' => 'Categoria a fost ștearsă.']);
    }
}
