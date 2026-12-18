<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\EventMember;
use App\Notifications\EventInvitation;
use App\Support\Planning\PlanningEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    private const LIMIT = 4;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $event = PlanningEvent::for($user);
        $isOwner = $event?->user_id === $user->id;

        return Inertia::render('Client/Planning/Team', [
            'hasEvent' => $event !== null,
            'isOwner' => $isOwner,
            'owner' => $event ? $event->user->only(['name', 'email']) : null,
            'members' => $event ? $event->members()->with('user:id,name')->get()->map(fn (EventMember $member) => [
                'id' => $member->id,
                'email' => $member->email,
                'name' => $member->user?->name,
                'accepted' => $member->accepted_at !== null,
                'is_me' => $member->user_id === $user->id,
            ]) : [],
            // Only a verified address proves the invitation is theirs.
            'invitations' => $user->email_verified_at
                ? EventMember::where('email', Str::lower($user->email))
                    ->whereNull('accepted_at')
                    ->with('event.user:id,name')
                    ->get()
                    ->map(fn (EventMember $member) => ['id' => $member->id, 'from' => $member->event->user->name])
                : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $event = PlanningEvent::require($user);
        abort_unless($event->user_id === $user->id, 403);

        $email = Str::lower($request->validate(
            ['email' => ['required', 'email', 'max:255']],
            ['email.required' => 'Scrie adresa de email.', 'email.email' => 'Adresa de email nu e validă.']
        )['email']);

        $error = match (true) {
            $email === Str::lower((string) $user->email) => 'Aceasta este adresa ta.',
            $event->members()->where('email', $email)->exists() => 'Ai invitat deja această adresă.',
            $event->members()->count() >= self::LIMIT => 'Poți invita cel mult '.self::LIMIT.' persoane.',
            default => null,
        };

        if ($error) {
            throw ValidationException::withMessages(['email' => $error]);
        }

        $event->members()->create(['email' => $email]);

        Notification::route('mail', $email)->notify(new EventInvitation($user->name));

        return back()->with('success', ['message' => 'Invitația a fost trimisă.']);
    }

    public function accept(Request $request, EventMember $member): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->email_verified_at && Str::lower((string) $user->email) === $member->email, 403);

        $member->update(['user_id' => $user->id, 'accepted_at' => now()]);
        PlanningEvent::select($user, $member->event);

        return redirect()->route('planning.checklist')->with('success', ['message' => 'Acum organizați împreună.']);
    }

    /** The owner removes someone, or a member leaves or declines. */
    public function destroy(Request $request, EventMember $member): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $member->event->user_id === $user->id
                || $member->user_id === $user->id
                || ($user->email_verified_at && Str::lower((string) $user->email) === $member->email),
            403
        );

        $member->delete();

        return back();
    }
}
