<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applied to every public route (report form, submission, tracking).
 *
 * Before the application sees the request, it erases the visitor's IP
 * address, user agent, referrer and proxy headers. Nothing further down
 * (controllers, exception reports, logs) can record what it never receives.
 *
 * This does not reach the web server's own access logs: see the README.
 */
class ForgetClientIdentity
{
    private const SERVER_KEYS = [
        'HTTP_USER_AGENT',
        'HTTP_REFERER',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED_HOST',
        'HTTP_X_REAL_IP',
        'HTTP_FORWARDED',
        'HTTP_CLIENT_IP',
        'HTTP_CF_CONNECTING_IP',
        'HTTP_TRUE_CLIENT_IP',
        'HTTP_X_CLIENT_IP',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_SEC_CH_UA',
        'HTTP_SEC_CH_UA_PLATFORM',
        'HTTP_SEC_CH_UA_MOBILE',
    ];

    public const ANONYMOUS_IP = '0.0.0.0';

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::SERVER_KEYS as $key) {
            $request->server->remove($key);
            $request->headers->remove(substr(str_replace('_', '-', $key), 5));
            unset($_SERVER[$key]);
        }

        $request->server->set('REMOTE_ADDR', self::ANONYMOUS_IP);
        $_SERVER['REMOTE_ADDR'] = self::ANONYMOUS_IP;

        return $next($request);
    }
}
