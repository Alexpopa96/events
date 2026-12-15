<?php

namespace App\Http\Controllers\Administration\Categories;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Approve extends Controller
{
    /** The admin may fix the spelling of the proposed name while approving it. */
    public function __invoke(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->approval_status === Category::PENDING, 409, 'Categoria nu așteaptă aprobare.');

        $data = $request->validate(['name' => ['required', 'string', 'min:3', 'max:60', 'regex:/\pL/u']]);
        $slug = Str::slug($data['name']);

        if (Category::where('slug', $slug)->whereKeyNot($category->id)->exists()) {
            throw ValidationException::withMessages(['name' => 'Există deja o categorie cu acest nume.']);
        }

        $category->approve(['name' => Str::squish($data['name']), 'slug' => $slug]);

        return back()->with('success', ['message' => 'Categoria a fost aprobată.']);
    }
}
