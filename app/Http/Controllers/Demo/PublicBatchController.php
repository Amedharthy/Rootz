<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Support\Demo\PublicBatchPresenter;
use Inertia\Inertia;
use Inertia\Response;

class PublicBatchController extends Controller
{
    public function __invoke(string $code): Response
    {
        $batch = Batch::with(['variety', 'zone.farm', 'harvest', 'placements'])->where('code', $code)->firstOrFail();

        return Inertia::render('batch/show', ['batch' => PublicBatchPresenter::present($batch)]);
    }
}
