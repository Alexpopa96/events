<?php

namespace App\Http\Controllers\Invitations;

use App\Http\Controllers\Controller;
use App\Models\InvitationDesign;
use App\Support\EventTypes;
use App\Support\Planning\Invitation;
use App\Support\Planning\PlanningEvent;
use App\Support\Seo\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The public shop: the designs on sale and the page where one is tried with your own words. */
class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $designs = InvitationDesign::active()->orderBy('position')->orderBy('id')->get();
        $types = $designs->pluck('event_type')->unique()->values();
        $type = $types->contains($request->query('tip')) ? $request->query('tip') : null;

        return Inertia::render('Invitations/Catalog', [
            'designs' => $designs->when($type, fn ($list) => $list->where('event_type', $type))->map->card()->values(),
            'types' => $types->map(fn (string $value) => ['value' => $value, 'label' => EventTypes::label($value)]),
            'type' => $type,
            'seo' => Seo::make(
                'Invitații digitale de nuntă, botez și aniversare',
                'Alege un model, completează datele și vezi gratuit cum arată. Trimite invitația prin link și primești confirmările online.',
                route('shop.index'),
            )->toArray(),
        ]);
    }

    public function show(Request $request, InvitationDesign $design): Response
    {
        abort_unless($design->is_active, 404);

        $user = $request->user();
        $event = $user && $user->can('submit quote request') ? PlanningEvent::for($user) : null;

        return Inertia::render('Invitations/Design', [
            'design' => $design->card(),
            'eventType' => EventTypes::label($design->event_type),
            // What the client already wrote, so another design is tried with the same words.
            'saved' => $event?->invitation ? Invitation::for($event) : null,
            'owned' => $event ? $event->ownsDesign($design) : $design->isFree(),
            'eventDate' => $event?->upcomingDay(),
            'seo' => Seo::make(
                "Invitație digitală „{$design->name}”",
                $design->description ?: 'Model de invitație digitală cu confirmare de prezență online.',
                route('shop.show', $design->slug),
            )->toArray(),
        ]);
    }

    /** The animated invitation on its own, full screen, with the client's words when there are any. */
    public function preview(Request $request, InvitationDesign $design): Response
    {
        $user = $request->user();
        abort_unless($design->is_active || $user?->isStaff(), 404);

        $event = $user && $user->can('submit quote request') ? PlanningEvent::for($user) : null;

        return Inertia::render('Invitations/Preview', [
            'design' => $design->card(),
            'saved' => $event?->invitation ? Invitation::for($event) : null,
            'owned' => $event ? $event->ownsDesign($design) : $design->isFree(),
        ]);
    }

    /** Behind `auth`: a visitor signs in or registers and lands back on the design, draft kept by the browser. */
    public function resume(InvitationDesign $design)
    {
        return redirect()->route('shop.show', $design->slug);
    }
}
