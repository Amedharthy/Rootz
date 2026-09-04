<?php

namespace Tests\Feature;

use App\Http\Middleware\SetSecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_core_security_headers_are_present(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $response->assertHeader('Permissions-Policy');
    }

    public function test_csp_is_not_enforced_in_local_or_testing(): void
    {
        // A strict CSP would block the Vite dev server's inline scripts, eval
        // and websocket, so it is production-only.
        $this->get('/')->assertHeaderMissing('Content-Security-Policy');
    }

    /**
     * Run the middleware directly, so the TLS- and environment-dependent
     * headers can be asserted without the testing environment suppressing the
     * CSP.
     */
    private function headersFor(string $appUrl, bool $forwardedHttps = false): SymfonyResponse
    {
        config(['app.url' => $appUrl]);

        $request = Request::create($appUrl.'/', 'GET');

        // Reproduce Coolify: Traefik forwards `X-Forwarded-Proto: https` even on
        // its plain-HTTP entrypoint, which makes $request->isSecure() lie.
        if ($forwardedHttps) {
            $request->server->set('HTTP_X_FORWARDED_PROTO', 'https');
            $request->server->set('HTTPS', 'on');
        }

        return (new SetSecurityHeaders)->handle($request, fn () => new Response('ok'));
    }

    private function cspFor(string $appUrl): string
    {
        $this->app->detectEnvironment(fn () => 'production');

        return (string) $this->headersFor($appUrl)->headers->get('Content-Security-Policy');
    }

    public function test_upgrade_insecure_requests_is_absent_on_an_http_origin(): void
    {
        // Regression test for a white-screen outage on the sister project. On an
        // HTTP-only origin this directive rewrites every same-origin asset URL
        // to https://, which has no listener, so all CSS/JS fail and the page
        // renders blank while curl still reports 200.
        $this->assertStringNotContainsString(
            'upgrade-insecure-requests',
            $this->cspFor('http://rootz.om'),
        );
    }

    public function test_upgrade_insecure_requests_is_present_once_the_origin_is_https(): void
    {
        $this->assertStringContainsString(
            'upgrade-insecure-requests',
            $this->cspFor('https://rootz.om'),
        );
    }

    public function test_hsts_is_not_emitted_on_an_http_origin_even_behind_a_lying_proxy(): void
    {
        // The bug this guards: gating on $request->isSecure() emits a one-year
        // HSTS pin on an HTTP-only site, because Traefik claims https. Every
        // browser that saw it would then refuse plain HTTP.
        $response = $this->headersFor('http://rootz.om', forwardedHttps: true);

        $this->assertSame('max-age=0', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_hsts_is_emitted_once_the_origin_is_https(): void
    {
        $response = $this->headersFor('https://rootz.om');

        $this->assertSame(
            'max-age=31536000; includeSubDomains',
            $response->headers->get('Strict-Transport-Security'),
        );
    }

    public function test_the_csp_allows_no_third_party_origins(): void
    {
        // ROOTZ self-hosts Satoshi and ships no analytics, so every directive
        // should be same-origin. If a CDN, font host or tag manager is ever
        // added, this is the test that should force the decision to be explicit.
        $this->assertStringNotContainsString('http', $this->cspFor('https://rootz.om'));
    }

    public function test_script_src_has_no_inline_escape_hatch_with_the_admin_panel_off(): void
    {
        // 'unsafe-inline' exists only for Ziggy's @routes block, which
        // resources/views/app.blade.php withholds while the panel is off --
        // which is how production runs.
        config(['features.admin_panel' => false]);

        $this->assertStringContainsString("script-src 'self'", $this->cspFor('https://rootz.om'));
        $this->assertStringNotContainsString("'unsafe-inline' https", $this->cspFor('https://rootz.om'));
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $this->cspFor('https://rootz.om'));
    }

    public function test_script_src_permits_inline_when_the_admin_panel_is_on(): void
    {
        config(['features.admin_panel' => true]);

        $this->assertStringContainsString(
            "script-src 'self' 'unsafe-inline'",
            $this->cspFor('https://rootz.om'),
        );
    }
}
