<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\EmailTwoFactor;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function __construct(private readonly StatefulGuard $guard)
    {
    }

    public function redirect(Request $request): RedirectResponse
    {
        // The native iOS app runs this flow in ASWebAuthenticationSession (Google
        // blocks embedded webviews) and gets a one-time token back via eventshub://.
        if ($request->boolean('app')) {
            $request->session()->put('google_app', true);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            if (! $user->google_id) {
                $user->forceFill(['google_id' => $googleUser->getId()])->save();
            }
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: $googleUser->getNickname(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => Hash::make(Str::random(32)),
                'email_verified_at' => now(),
            ]);

            $user->assignRole('client');

            event(new Registered($user));
        }

        if ($request->session()->pull('google_app')) {
            $token = Str::random(64);
            Cache::put('app-login:'.$token, $user->getKey(), now()->addMinutes(2));

            return redirect()->away('eventshub://auth?token='.$token);
        }

        // Accounts with two-step verification still owe the emailed code.
        if ($user->hasEmailTwoFactor()) {
            EmailTwoFactor::beginLogin($request, $user, true);

            return redirect()->route('email-two-factor.challenge');
        }

        $this->guard->login($user, true);

        $request->session()->regenerate();

        return redirect()->intended(route($user->wasRecentlyCreated ? 'my-event.edit' : 'dashboard', absolute: false));
    }

    /** Completes a native-app Google login inside the app's webview. */
    public function appLogin(Request $request): RedirectResponse
    {
        $userId = Cache::pull('app-login:'.$request->query('token'));
        $user = $userId ? User::find($userId) : null;

        abort_unless($user, 403);

        if ($user->hasEmailTwoFactor()) {
            EmailTwoFactor::beginLogin($request, $user, true);

            return redirect()->route('email-two-factor.challenge');
        }

        $this->guard->login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
