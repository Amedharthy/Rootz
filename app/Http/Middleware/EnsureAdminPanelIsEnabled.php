<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks the admin surface unless the `features.admin_panel` flag is on.
 *
 * Aborting with 404 rather than 403 is deliberate: a 403 tells the caller that
 * something is there to be reached, while a 404 is indistinguishable from a
 * route that was never defined.
 *
 * @see config/features.php
 */
class EnsureAdminPanelIsEnabled
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('features.admin_panel'), 404);

        return $next($request);
    }
}
