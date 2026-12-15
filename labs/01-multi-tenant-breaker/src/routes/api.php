<?php

use App\Http\Controllers\LabController;
use Illuminate\Support\Facades\Route;

Route::middleware('tenancy')->group(function () {
    Route::get('/me', [LabController::class, 'me']);
    Route::get('/orders', [LabController::class, 'orders']);                          // V1
    Route::post('/exports', [LabController::class, 'createExport']);                  // V2
    Route::get('/exports/{id}', [LabController::class, 'showExport']);
    Route::get('/conversations/{id}/messages', [LabController::class, 'messages']);   // V3
    Route::patch('/team/role', [LabController::class, 'setRole']);                    // V4
});
