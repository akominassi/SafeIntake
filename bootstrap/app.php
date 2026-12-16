<?php

use App\Http\Middleware\ForgetClientIdentity;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Public pages: no session, no cookie, no CSRF token,
            // and the client's identity is erased before anything runs.
            Route::middleware('public')->group(base_path('routes/public.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->group('public', [
            ForgetClientIdentity::class,
            SetLocale::class,
            SubstituteBindings::class,
        ]);

        $middleware->web(append: [SetLocale::class]);
        // Set the language before the login redirect, so it is kept.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, SetLocale::class);

        $middleware->redirectGuestsTo(fn () => localized_route('admin.login'));
        $middleware->redirectUsersTo(fn () => localized_route('admin.reports.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Never echo submitted input back in validation errors.
        $exceptions->dontFlash(['wrapped_key', 'payload', 'attachment', 'code', 'password', 'public_key']);
    })->create();
