<?php

use App\Http\Controllers\Demo\BatchController;
use App\Http\Controllers\Demo\ClientPortalController;
use App\Http\Controllers\Demo\FarmOverviewController;
use App\Http\Controllers\Demo\PreviewController;
use App\Http\Controllers\Demo\PublicBatchController;
use App\Models\Batch;
use Illuminate\Support\Facades\Route;

/*
 * The event demo. Everything is off unless config/demo.php says otherwise.
 *
 * Batches are looked up by hand in the controllers instead of through route
 * model binding: binding runs before `demo.access`, so a visitor without the
 * password could tell real codes (401) from invented ones (404).
 */
Route::middleware('demo.access')->group(function () {
    Route::prefix('farm')->group(function () {
        Route::get('/', [FarmOverviewController::class, 'show']);
        Route::post('alerts/{alert}/acknowledge', [FarmOverviewController::class, 'acknowledge'])->whereNumber('alert');

        Route::get('batches', [BatchController::class, 'index']);
        Route::get('batches/create', [BatchController::class, 'create']);
        Route::post('batches', [BatchController::class, 'store']);

        Route::where(['code' => Batch::CODE_PATTERN])->group(function () {
            Route::get('batches/{code}', [BatchController::class, 'show']);
            Route::get('batches/{code}/edit', [BatchController::class, 'edit']);
            Route::put('batches/{code}', [BatchController::class, 'update']);
            Route::post('batches/{code}/advance', [BatchController::class, 'advance']);
            Route::get('batches/{code}/qr.svg', [BatchController::class, 'qr']);
        });

        Route::get('ai', PreviewController::class);
    });

    Route::get('client', [ClientPortalController::class, 'show']);
    Route::post('client/orders', [ClientPortalController::class, 'order']);
});

// Public: this is where a printed QR code lands.
Route::get('batch/{code}', PublicBatchController::class)
    ->where('code', Batch::CODE_PATTERN)
    ->middleware('demo.public');
