<?php

use App\Http\Controllers\Api\Backoffice\ServiceFormController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:service-form']
], function () {
    Route::controller(ServiceFormController::class)->group(function () {
        Route::put('/{serviceForm}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{serviceForm}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });

    Route::apiResource('/', ServiceFormController::class, ['parameters' => ['' => 'serviceForm']]);
});