<?php

use App\Http\Controllers\Api\Backoffice\CardController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

// 'permission.actions:card', 'record.access:card'
Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(CardController::class)->group(function () {
        Route::put('/{card}/restore', 'restore')->name('restore')->withTrashed();
        Route::post('export-csv', 'exportCsv')->name('export-csv');
        Route::delete('{card}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
        Route::put('/{card}/status', 'status')->name('status');
    });
    Route::apiResource('/', CardController::class, ['parameters' => ['' => 'card']]);
});