<?php

namespace App\Http\Middleware;

use App\Support\Demo\DemoAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Gates the public QR pages, and keeps them out of search results. */
class EnsurePublicBatchesAreEnabled
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(DemoAccess::publicBatchesAreOpen(), 404);

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
