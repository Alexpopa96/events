<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff work in the admin panel only: the pages built on the client template
 * send them back to their dashboard.
 */
class KeepStaffOutOfClientPages
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isStaff()) {
            abort_unless($request->isMethod('GET'), 403);

            return redirect()->route('home');
        }

        return $next($request);
    }
}
