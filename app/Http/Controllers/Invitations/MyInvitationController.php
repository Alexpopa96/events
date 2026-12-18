<?php

namespace App\Http\Controllers\Invitations;

use App\Http\Controllers\Controller;
use App\Models\ClientEvent;
use App\Models\InvitationDesign;
use App\Models\InvitationOrder;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\NewInvitationOrder;
use App\Support\Billing;
use App\Support\InvoiceSettings;
use App\Support\Planning\AlbumImage;
use App\Support\Planning\Invitation;
use App\Support\Planning\PlanningEvent;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

/** The client's own invitation: saving it, paying for its design and sharing it. */
class MyInvitationController extends Controller
{
    public function show(Request $request): Response
    {
        $event = PlanningEvent::for($request->user());
        $design = $event?->invitationDesign;
        $active = $event?->activeDesign();

        if ($active && ! $event->invitation_public_token) {
            $event->update(['invitation_public_token' => Str::random(32)]);
        }

        $link = $active ? route('invitation.public', $event->invitation_public_token) : null;
        $order = $event?->invitationOrders()->with('design')->latest('id')->first();

        return Inertia::render('Invitations/Mine', [
            'design' => $design?->card(),
            'invitation' => $design ? Invitation::for($event) : null,
            'owned' => $design ? $event->ownsDesign($design) : false,
            // While another design is only being tried, the guests keep seeing this one.
            'activeDesign' => $active && $active->id !== $design?->id ? $active->name : null,
            'order' => $order?->summary(),
            'bank' => collect(InvoiceSettings::all())->only(['name', 'bank', 'iban']),
            'link' => $link,
            // Drawn here so the link never leaves for an outside QR service.
            'qr' => $link ? 'data:image/svg+xml;base64,'.base64_encode(
                (new Writer(new ImageRenderer(new RendererStyle(512, 2), new SvgImageBackEnd)))->writeString($link)
            ) : null,
            'hasInvoice' => $this->invoices($request->user())->exists(),
        ]);
    }

    public function store(Request $request, InvitationDesign $design): RedirectResponse
    {
        abort_unless($design->is_active, 404);

        $data = $request->validate([
            // The names are enough for a title.
            'title' => ['nullable', 'required_without_all:names.0,names.1', 'string', 'max:120'],
            'names' => ['nullable', 'array', 'max:2'],
            'names.*' => ['nullable', 'string', 'max:55'],
            'godparents' => ['nullable', 'string', 'max:300'],
            'locations' => ['nullable', 'array', 'max:2'],
            'locations.*.kind' => ['required', 'distinct', 'in:religious,party'],
            'locations.*.name' => ['nullable', 'string', 'max:150'],
            'locations.*.address' => ['nullable', 'string', 'max:250'],
            'locations.*.time' => ['nullable', 'date_format:H:i'],
            // The exact spot picked on the map.
            'locations.*.lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:locations.*.lng'],
            'locations.*.lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:locations.*.lat'],
            'hosts' => ['nullable', 'string', 'max:500'],
            'message' => ['nullable', 'string', 'max:1000'],
            'date' => ['nullable', 'date'],
            'time' => ['nullable', 'date_format:H:i'],
            'venue' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:250'],
            'respond_by' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'remove_photo' => ['boolean'],
        ], [
            'title.required_without_all' => 'Scrie numele sau un titlu.',
            'photo.*' => 'Alege o poză JPG, PNG sau WebP de cel mult 15 MB.',
        ]);

        $data = $this->composed($data);
        $user = $request->user();
        $event = PlanningEvent::for($user) ?? ClientEvent::create([
            'user_id' => $user->id,
            'event_type' => $design->event_type,
            'event_date' => $data['date'] ?? null,
            'date_precision' => isset($data['date']) ? 'day' : null,
        ]);

        $old = $event->invitation['photo'] ?? null;
        $photo = $old;

        if ($request->hasFile('photo')) {
            $photo = "invitation-photos/{$event->id}/".Str::random(32).'.jpg';
            Storage::disk('public')->put($photo, AlbumImage::encode($request->file('photo'), 1600));
        } elseif ($request->boolean('remove_photo')) {
            $photo = null;
        }

        if ($old && $old !== $photo) {
            Storage::disk('public')->delete($old);
        }

        unset($data['remove_photo']);

        // A date first written here is the event's date too; one already set is left alone.
        if (! $event->event_date && isset($data['date']) && $data['date'] >= today()->toDateString()) {
            $event->fill(['event_date' => $data['date'], 'date_precision' => 'day']);
        }

        $event->update(['invitation' => ['photo' => $photo] + $data, 'invitation_design_id' => $design->id]);

        return redirect()->route('my-invitation.show')->with('success', ['message' => 'Invitația a fost salvată.']);
    }

    /**
     * The title falls back to the names, and the single venue, address and hour that the guest list
     * and the simple invitation page know are taken from the places.
     */
    private function composed(array $data): array
    {
        $data['names'] = array_values(array_filter($data['names'] ?? []));
        $data['title'] = ($data['title'] ?? null) ?: implode(' & ', $data['names']);

        if (! array_key_exists('locations', $data)) {
            return $data;
        }

        $places = collect($data['locations']);
        $data['locations'] = $places->filter(fn (array $place) => filled($place['name'] ?? null) || filled($place['address'] ?? null) || filled($place['lat'] ?? null))->values()->all();
        $main = collect($data['locations'])->firstWhere('kind', 'party') ?? $data['locations'][0] ?? null;

        return [
            ...$data,
            'venue' => $main['name'] ?? null,
            'address' => $main['address'] ?? null,
            // The places come in the order of the day, so the first hour is when it starts.
            'time' => $places->pluck('time')->filter()->first(),
        ];
    }

    /**
     * Paid by bank transfer and confirmed by staff, like the event package. Only in development
     * (BILLING_MODE=simulated) does it unlock at once.
     */
    public function order(Request $request): RedirectResponse
    {
        $user = $request->user();
        $event = PlanningEvent::require($user);
        $design = $event->invitationDesign;
        abort_unless($design && $design->is_active, 422, 'Alege întâi un model.');

        if ($event->ownsDesign($design)) {
            return back();
        }

        $order = DB::transaction(function () use ($event, $user, $design) {
            $event->newQuery()->whereKey($event->id)->lockForUpdate()->first();

            // One at a time: a reference already quoted in a transfer must not be replaced silently.
            return $event->invitationOrders()->pending()->first() ?? $event->invitationOrders()->create([
                'user_id' => $user->id,
                'invitation_design_id' => $design->id,
                'amount' => $design->price,
                'currency' => 'RON',
                'status' => InvitationOrder::PENDING,
            ]);
        });

        if ($order->invitation_design_id !== $design->id) {
            return back()->with('error', ['message' => 'Ai deja o comandă în așteptare. Anuleaz-o ca să comanzi alt model.']);
        }

        if (Billing::isSimulated()) {
            $order->confirm();

            return back()->with('success', ['message' => 'Plată reușită. Invitația este activă.']);
        }

        if ($order->wasRecentlyCreated) {
            User::role('admin')->get()->each->notify(new NewInvitationOrder($order->load('user', 'design')));
        }

        return back()->with('success', ['message' => 'Comanda a fost trimisă. Invitația se activează după ce confirmăm transferul.']);
    }

    public function cancel(Request $request): RedirectResponse
    {
        PlanningEvent::require($request->user())->invitationOrders()->pending()
            ->update(['status' => InvitationOrder::CANCELED, 'decided_at' => now()]);

        return back();
    }

    /** Only whoever paid sees the invoice. */
    public function invoice(Request $request): View
    {
        return view('invoices.show', ['invoice' => $this->invoices($request->user())->latest('id')->firstOrFail()]);
    }

    private function invoices(User $user)
    {
        return Invoice::where('user_id', $user->id)->where('description', 'like', 'Invitație digitală%');
    }
}
