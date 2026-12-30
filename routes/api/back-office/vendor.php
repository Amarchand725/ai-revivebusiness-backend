<?php

use App\Http\Controllers\Api\Backoffice\VendorController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:vendor']
], function () {
    Route::controller(VendorController::class)->group(function () {
        Route::post('export-csv', 'exportCsv')->name('export-csv');
        Route::put('/{vendor}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{vendor}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });

    Route::apiResource('/', VendorController::class,  ['parameters' => ['' => 'vendor']]);
});