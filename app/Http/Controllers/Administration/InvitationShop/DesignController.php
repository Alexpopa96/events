<?php

namespace App\Http\Controllers\Administration\InvitationShop;

use App\Http\Controllers\Controller;
use App\Models\InvitationDesign;
use App\Models\InvitationOrder;
use App\Support\EventTypes;
use App\Support\Invitations\Themes;
use App\Support\Planning\AlbumImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Staff side of the shop: the designs on sale and the orders waiting for their transfer. */
class DesignController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Administration/InvitationShop/Index', [
            'designs' => InvitationDesign::query()
                ->withCount(['orders', 'orders as sales_count' => fn ($query) => $query->where('status', InvitationOrder::CONFIRMED)])
                ->orderBy('position')->orderBy('id')->get()
                ->map(fn (InvitationDesign $design) => $design->card() + $design->only(['is_active', 'position', 'orders_count', 'sales_count'])),
            'orders' => InvitationOrder::pending()->with(['user:id,name,email', 'design:id,name'])->oldest()->get()
                ->map(fn (InvitationOrder $order) => [...$order->summary(), 'client' => $order->user->only(['name', 'email'])]),
            'themes' => Themes::options(),
            'fonts' => Themes::FONTS,
            'eventTypes' => EventTypes::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        InvitationDesign::create($this->data($request));

        return back()->with('success', ['message' => 'Modelul a fost adăugat.']);
    }

    public function update(Request $request, InvitationDesign $design): RedirectResponse
    {
        $old = $design->image_path;
        $design->update($this->data($request, $design));

        if ($old && $old !== $design->image_path) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('success', ['message' => 'Modelul a fost salvat.']);
    }

    /** A design someone ordered stays on record; it can only be taken off sale. */
    public function destroy(InvitationDesign $design): RedirectResponse
    {
        abort_if($design->orders()->exists(), 422, 'Modelul are comenzi. Dezactivează-l în loc să îl ștergi.');

        if ($design->image_path) {
            Storage::disk('public')->delete($design->image_path);
        }

        $design->delete();

        return back()->with('success', ['message' => 'Modelul a fost șters.']);
    }

    private function data(Request $request, ?InvitationDesign $design = null): array
    {
        $color = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            // A type switched off later must not block editing the design.
            'event_type' => ['required', Rule::in([...EventTypes::values(), $design?->event_type])],
            'theme' => ['required', Rule::in(array_keys(Themes::ALL))],
            'font' => ['required', Rule::in(Themes::FONTS)],
            'price' => ['required', 'numeric', 'min:0', 'max:10000'],
            'description' => ['nullable', 'string', 'max:500'],
            'colors.background' => $color,
            'colors.ink' => $color,
            'colors.accent' => $color,
            'is_active' => ['required', 'boolean'],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'remove_image' => ['boolean'],
        ], ['name.required' => 'Dă un nume modelului.']);

        if ($request->hasFile('image')) {
            $data['image_path'] = 'invitation-designs/'.Str::random(32).'.jpg';
            Storage::disk('public')->put($data['image_path'], AlbumImage::encode($request->file('image'), 1600));
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        unset($data['image'], $data['remove_image']);

        return $data;
    }
}
