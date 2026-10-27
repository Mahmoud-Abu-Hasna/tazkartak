<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Server-side gate for the internal admin panel — admin/staff flag required. */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Guests → login (so the panel never 403s someone who simply isn't signed in).
        if (! $request->user()) {
            return redirect()->guest(route('login'));
        }

        abort_unless($request->user()->isAdmin(), 403);

        return $next($request);
    }
}
