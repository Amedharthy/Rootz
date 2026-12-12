<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Support\Demo\PreviewAnswers;
use Inertia\Inertia;
use Inertia\Response;

class PreviewController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('farm/ai', ['examples' => PreviewAnswers::all()]);
    }
}
