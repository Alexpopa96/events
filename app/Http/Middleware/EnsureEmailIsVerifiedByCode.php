<?php

namespace App\Http\Middleware;

use App\Services\EmailVerificationCodeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Clients and providers must confirm their email before the actions that reach
 * other people (quote requests, messages, offers, reviews, listings).
 */
class EnsureEmailIsVerifiedByCode
{
    public function __construct(private readonly EmailVerificationCodeService $codes)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->email_verified_at !== null || ! $user->hasAnyRole(['client', 'furnizor'])) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403, 'Verifică-ți adresa de email pentru a continua.');

        if (! $this->codes->hasPending($user)) {
            $this->codes->send($user);
        }

        // Where to come back to once the code is in: the page itself, or the one the form was sent from.
        redirect()->setIntendedUrl($request->isMethod('get') ? $request->fullUrl() : url()->previous());

        return redirect()->route('verification.notice');
    }
}
