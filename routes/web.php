<?php

use App\Http\Controllers\ForwardTraceController;
use App\Http\Controllers\TraceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

// Traceability views (admin only).
Route::middleware(['web', 'auth'])->group(function () {
    // Backward: export order -> source vendor/origin/harvest.
    Route::get('/admin/exports/{export}/trace', [TraceController::class, 'show'])
        ->name('exports.trace');

    // Forward: a raw batch / processed lot -> which customers received it (recall).
    Route::get('/admin/batches/{batch}/forward-trace', [ForwardTraceController::class, 'batch'])
        ->name('batches.forward-trace');
    Route::get('/admin/processes/{process}/forward-trace', [ForwardTraceController::class, 'process'])
        ->name('processes.forward-trace');
});
