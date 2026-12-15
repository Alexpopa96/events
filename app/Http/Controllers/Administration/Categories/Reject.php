<?php

namespace App\Http\Controllers\Administration\Categories;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Notifications\CategoryRejected;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Reject extends Controller
{
    /** Listings already waiting for review go back to the provider, who has to pick another category. */
    public function __invoke(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->approval_status === Category::PENDING, 409, 'Categoria nu așteaptă aprobare.');

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $category->update(['approval_status' => Category::REJECTED]);

        $category->listings()->where('status', 'pending_review')->get()->each->update([
            'status' => 'rejected',
            'rejection_reason' => "Categoria „{$category->name}” nu a fost aprobată: {$data['reason']} Alege altă categorie.",
        ]);

        $category->interestedUsers()->each->notify(new CategoryRejected($category, $data['reason']));

        return back()->with('success', ['message' => 'Categoria a fost respinsă.']);
    }
}
