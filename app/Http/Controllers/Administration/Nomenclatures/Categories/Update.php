<?php

namespace App\Http\Controllers\Administration\Nomenclatures\Categories;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Nomenclatures\CategoryForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Update extends Controller
{
    /** The slug is left alone: it is part of public, indexed URLs. */
    public function __invoke(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->approval_status === Category::APPROVED, 404);

        $category->update(CategoryForm::validate($request, $category));

        return back()->with('success', ['message' => 'Categoria a fost actualizată.']);
    }
}
