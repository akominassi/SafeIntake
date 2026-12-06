<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Language comes from the ?lang= query parameter, never from a cookie,
 * so public pages can stay completely cookie-free. French is the default.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->query('lang');

        if (is_string($lang) && in_array($lang, config('safeintake.locales'), true)) {
            app()->setLocale($lang);
        }

        return $next($request);
    }
}
