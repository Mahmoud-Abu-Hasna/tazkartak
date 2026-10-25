<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /** Locales the app supports (Arabic default, English secondary). */
    public const SUPPORTED = ['ar', 'en'];

    /**
     * Resolve the active locale for every web request, in priority order:
     * authenticated user's saved preference → session → app default (ar).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Auth::user()?->locale
            ?? $request->session()->get('locale')
            ?? config('app.locale');

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = config('app.locale');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
