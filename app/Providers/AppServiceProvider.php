<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Coolify's Traefik proxy forwards `X-Forwarded-Proto: https` to the
        // container even on its plain-HTTP (port 80) entrypoint. Laravel trusts
        // that header -- see the trustProxies call in bootstrap/app.php -- and
        // so generates https:// URLs for Vite assets and the preloaded-asset
        // Link headers. While the site is served over HTTP only, those https
        // URLs point at a port nothing is listening on: the CSS and JS never
        // load and the page renders as a blank white screen. `curl` still gets
        // a 200, so the failure is invisible from a terminal.
        //
        // APP_URL is the only trustworthy signal for how the site is actually
        // reachable, so pin URL generation to its scheme. Setting APP_URL to
        // https:// once a real certificate is issued flips this back with no
        // code change.
        URL::forceScheme(
            parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https' ? 'https' : 'http'
        );
    }
}
