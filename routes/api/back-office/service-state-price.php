<?php

use App\Http\Controllers\Api\Backoffice\ServiceStatePriceController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:service-state-price']
], function () {
    Route::controller(ServiceStatePriceController::class)->group(function () {
        Route::put('/{serviceStatePrice}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{serviceStatePrice}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });

    Route::apiResource('/', ServiceStatePriceController::class, ['parameters' => ['' => 'serviceStatePrice']]);
});