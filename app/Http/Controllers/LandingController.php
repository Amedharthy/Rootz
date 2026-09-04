<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    /**
     * Show the public marketing page.
     *
     * The page copy lives in `resources/js/data/landing-content.ts` rather than
     * being passed as props: it is static, it changes through version control,
     * and keeping it client-side means this route serves no database queries.
     * If the copy ever needs to be editable at runtime, move it into props here
     * and the components will not need to change -- they already take their
     * content through typed properties.
     */
    public function __invoke(Request $request): Response
    {
        return Inertia::render('landing');
    }
}
