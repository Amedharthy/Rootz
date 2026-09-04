<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Attaches security headers to every web response.
 *
 * nginx already sets X-Content-Type-Options, X-Frame-Options and
 * Referrer-Policy (docker/nginx/nginx.conf), so three of these are duplicated
 * at the proxy. That is deliberate: setting them here means they survive
 * `php artisan serve`, `composer dev`, and any future change to how the
 * container fronts PHP.
 */
class SetSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Safe in every environment, including local development.
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), browsing-topics=()');

        // Whether the site is genuinely reachable over HTTPS.
        //
        // Do NOT use $request->isSecure() for this. Coolify's Traefik forwards
        // `X-Forwarded-Proto: https` even on its plain-HTTP port-80 entrypoint,
        // and trustProxies honours that header, so isSecure() returns true on a
        // site with no TLS listener at all. APP_URL is the only trustworthy
        // signal -- and it is the same one AppServiceProvider uses to pick the
        // URL scheme, so the two cannot drift apart.
        $isHttps = parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https';

        if ($isHttps) {
            // Pin the browser to HTTPS for a year, closing the downgrade window
            // an attacker could use to strip TLS on a later visit.
            // includeSubDomains covers subdomains; do not add `preload` without
            // being certain, as preload lists are slow to back out of.
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } else {
            // Actively expire any pin a previous deploy may have set. Emitting a
            // one-year HSTS header while the origin is still HTTP-only makes
            // every browser that saw it refuse plain HTTP and force an https://
            // URL that does not answer -- which takes the site off the internet
            // for those visitors until the pin lapses. max-age=0 clears it on
            // the next successful HTTP response.
            $response->headers->set('Strict-Transport-Security', 'max-age=0');
        }

        // CSP is production-only: the Vite dev server needs inline scripts, eval
        // and a websocket that a strict policy would block.
        if (! app()->environment('local', 'testing')) {
            $response->headers->set('Content-Security-Policy', implode('; ', array_filter([
                // ROOTZ is strictly same-origin. Satoshi is self-hosted
                // (resources/fonts) and there is no analytics, no tag manager
                // and no Google Fonts, so nothing here needs a third-party
                // origin. Adding one later means adding it here too.
                "default-src 'self'",
                $this->scriptSrc(),
                // Inertia and Radix set element styles inline at runtime, which
                // a nonce cannot cover.
                "style-src 'self' 'unsafe-inline'",
                "font-src 'self' data:",
                "img-src 'self' data:",
                "connect-src 'self'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
                "object-src 'none'",
                // Only once TLS actually exists. On an HTTP-only origin this
                // directive rewrites every same-origin asset URL to https://,
                // which has no listener -- so all CSS and JS fail and the page
                // renders blank. curl ignores CSP, which is why the assets
                // still look fine to a plain request.
                $isHttps ? 'upgrade-insecure-requests' : null,
            ])));
        }

        return $response;
    }

    /**
     * The script-src directive.
     *
     * Ziggy's @routes helper emits an inline <script>, which needs
     * 'unsafe-inline'. resources/views/app.blade.php only renders it when the
     * admin panel is on, and in production that flag is off -- so the public
     * site gets a script-src with no inline escape hatch at all. The production
     * build emits only external module scripts, so nothing else needs it.
     */
    private function scriptSrc(): string
    {
        return config('features.admin_panel')
            ? "script-src 'self' 'unsafe-inline'"
            : "script-src 'self'";
    }
}
