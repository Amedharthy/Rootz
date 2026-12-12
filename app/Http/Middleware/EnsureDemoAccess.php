<?php

namespace App\Http\Middleware;

use App\Models\DemoAccessLog;
use App\Support\Demo\DemoAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * HTTP Basic Auth in front of /farm and /client.
 *
 * Laravel's own `auth.basic` needs a users table and email logins; the demo has
 * one shared credential, held in the environment. It is compared as plain text
 * rather than against a bcrypt hash because Basic Auth resends it with every
 * request, and each of those would pay the hashing cost.
 *
 * @see config/demo.php
 */
class EnsureDemoAccess
{
    private const MAX_FAILURES = 10;

    private const FAILURE_WINDOW = 600;

    private const VISIT_WINDOW = 1800;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(DemoAccess::isOpen(), 404);

        return $this->markPrivate($this->respond($request, $next));
    }

    private function respond(Request $request, Closure $next): Response
    {
        $limiterKey = 'demo-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_FAILURES)) {
            $this->logOncePerWindow($request, DemoAccessLog::LOCKED_OUT);

            return response('Too many failed logins. Try again in a few minutes.', 429, [
                'Retry-After' => (string) RateLimiter::availableIn($limiterKey),
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        if (! $this->credentialsMatch($request)) {
            // A browser's first request never carries credentials. That is the
            // normal handshake, not a failed login.
            if ($request->getUser() !== null || $request->getPassword() !== null) {
                RateLimiter::hit($limiterKey, self::FAILURE_WINDOW);
                $this->log($request, DemoAccessLog::DENIED);
            }

            // One realm for both paths, so one login covers them.
            return response('Login required.', 401, [
                'WWW-Authenticate' => 'Basic realm="Rootz demo", charset="UTF-8"',
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        $this->logOncePerWindow($request, DemoAccessLog::GRANTED);

        return $next($request);
    }

    private function credentialsMatch(Request $request): bool
    {
        $username = hash_equals((string) config('demo.username'), (string) $request->getUser());
        $password = hash_equals((string) config('demo.password'), (string) $request->getPassword());

        return $username && $password;
    }

    private function logOncePerWindow(Request $request, string $result): void
    {
        $key = 'demo-visit:'.sha1($result.'|'.$request->ip().'|'.$request->userAgent());

        if (Cache::add($key, true, self::VISIT_WINDOW)) {
            $this->log($request, $result);
        }
    }

    private function log(Request $request, string $result): void
    {
        // Losing a log line is better than losing the demo.
        rescue(fn () => DemoAccessLog::create([
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490),
            'path' => Str::limit('/'.ltrim($request->path(), '/'), 250),
            'result' => $result,
        ]));
    }

    private function markPrivate(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
