<?php

use App\Models\DemoAccessLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$demoHasData = fn (): bool => config('demo.enabled') || config('demo.public_batch_enabled');

// Just after midnight in Muscat, when every day counter moves on.
Schedule::command('demo:reset')
    ->dailyAt('00:05')
    ->timezone(config('demo.timezone'))
    ->when($demoHasData);

Schedule::command('model:prune', ['--model' => [DemoAccessLog::class]])
    ->dailyAt('00:20')
    ->timezone(config('demo.timezone'))
    ->when($demoHasData);
