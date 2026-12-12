<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', LandingController::class)->name('home');
Route::post('/contact', ContactController::class);

require __DIR__.'/demo.php';

/*
 * Everything below is the admin surface. It is gated by the
 * `features.admin_panel` flag, which defaults to off -- see config/features.php.
 */
Route::middleware('admin-panel')->group(function () {
    Route::get('dashboard', fn () => Inertia::render('dashboard'))
        ->middleware('auth')
        ->name('dashboard');

    require __DIR__.'/settings.php';
    require __DIR__.'/auth.php';
});
