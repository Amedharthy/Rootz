<?php

use App\Http\Middleware\EnsureAdminPanelIsEnabled;
use App\Http\Middleware\EnsureDemoAccess;
use App\Http\Middleware\EnsurePublicBatchesAreEnabled;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetSecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetSecurityHeaders::class,
        ]);

        $middleware->alias([
            'admin-panel' => EnsureAdminPanelIsEnabled::class,
            'demo.access' => EnsureDemoAccess::class,
            'demo.public' => EnsurePublicBatchesAreEnabled::class,
        ]);

        /*
         * Must run before authentication. Laravel sorts route middleware by
         * its priority list, and `auth` sits on that list while a plain alias
         * does not -- so without this, hitting a gated settings route while
         * logged out would redirect to login (302) instead of returning the
         * 404 that hides the surface.
         *
         * The anchor is the AuthenticatesRequests *interface*, which is what
         * the priority list actually holds; naming the concrete Authenticate
         * class here matches nothing and silently appends to the end instead.
         */
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnsureAdminPanelIsEnabled::class,
        );

        /*
         * In production the container sits behind Coolify's Traefik proxy, so
         * REMOTE_ADDR is the proxy and the real client details arrive in
         * X-Forwarded-* headers. Without this, every visitor looks like the
         * proxy and Laravel cannot see the forwarded scheme at all.
         *
         * Trust only the private ranges the proxy actually sits on. Setting
         * TRUSTED_PROXIES=* would let any client forge X-Forwarded-For and
         * X-Forwarded-Host, which is a rate-limit bypass and a cache/redirect
         * poisoning vector -- so leave the variable unset and keep this default
         * unless the proxy's exact CIDR is known and narrower.
         *
         * Note that trusting the proxy is what makes $request->isSecure()
         * unreliable here: Traefik sends X-Forwarded-Proto: https even on its
         * plain-HTTP entrypoint. See AppServiceProvider::boot().
         */
        $middleware->trustProxies(
            at: explode(',', (string) env('TRUSTED_PROXIES', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.1')),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        /*
         * Sessions live in a cookie, and Laravel flashes the submitted input
         * back on a validation error. A long message would push that cookie
         * past the 4 KB browsers accept, and the browser would drop it along
         * with the errors. Inertia keeps form state client-side, so nothing
         * needs these flashed.
         */
        $exceptions->dontFlash(['message', 'notes', 'allocations', 'items']);

        /*
         * A page left open past the session lifetime fails its CSRF check.
         * Send the visitor back with a fresh token and their text intact,
         * instead of showing Laravel's "Page Expired" inside a modal.
         */
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($response->getStatusCode() === 419 && $request->header('X-Inertia')) {
                return back(303, fallback: '/')->withErrors(['expired' => 'This page had been open too long. Please try again.']);
            }

            return $response;
        });
    })->create();
