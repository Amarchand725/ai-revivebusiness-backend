<?php

use App\Http\Controllers\Api\Backoffice\TeamController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:team', 'record.access:team']
], function () {
    Route::controller(TeamController::class)->group(function () {
        Route::put('/{team}/restore', 'restore')->name('restore')->withTrashed();
        Route::post('export-csv', 'exportCsv')->name('export-csv');
        Route::delete('{team}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
        Route::put('/{team}/status', 'status')->name('status');
    });
    Route::apiResource('/', TeamController::class, ['parameters' => ['' => 'team']]);
});