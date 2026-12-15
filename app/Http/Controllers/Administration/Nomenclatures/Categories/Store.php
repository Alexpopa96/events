<?php

namespace App\Http\Controllers\Administration\Nomenclatures\Categories;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Nomenclatures\CategoryForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Store extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = CategoryForm::validate($request);

        Category::updateOrCreate(
            ['slug' => Str::slug($data['name'])],
            [...$data, 'approval_status' => Category::APPROVED],
        );

        return back()->with('success', ['message' => 'Categoria a fost adăugată.']);
    }
}
