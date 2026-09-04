<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin Panel
    |--------------------------------------------------------------------------
    |
    | Gates the authenticated surface -- the dashboard, account settings, and
    | every authentication route (login, registration, password reset). While
    | this is disabled those routes abort with a 404 rather than a 403, since
    | a 403 would confirm that something exists behind the URL, which is
    | exactly what we are trying not to advertise.
    |
    | This is enforced by middleware rather than by skipping route
    | registration. The externally visible result is the same, but the flag
    | stays flippable at runtime, which keeps it testable in both states.
    |
    | This defaults to FALSE on purpose. ROOTZ is currently a public landing
    | page with no admin surface, so a missing or misspelt environment variable
    | should fail closed and leave production locked down, not open it up.
    |
    | Note that leaving registration reachable while the dashboard is gone
    | would let strangers create accounts that lead nowhere, so the whole
    | surface moves together rather than piecemeal.
    |
    */

    'admin_panel' => (bool) env('FEATURE_ADMIN_PANEL', false),

];
