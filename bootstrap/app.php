<?php

use App\Http\Middleware\EnsureAdminPanelIsEnabled;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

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
        ]);

        $middleware->alias([
            'admin-panel' => EnsureAdminPanelIsEnabled::class,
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
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
