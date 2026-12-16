<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Language comes from the ?lang= query parameter, never from a cookie,
 * so public pages can stay completely cookie-free. French is the default.
 * The organisation area already has a session: there, the choice is kept in it.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->hasSession() ? $request->session() : null;
        $lang = $request->query('lang') ?? $session?->get('lang');

        if (is_string($lang) && in_array($lang, config('safeintake.locales'), true)) {
            app()->setLocale($lang);
            $session?->put('lang', $lang);
        }

        return $next($request);
    }
}
