<?php

use App\Http\Controllers\Api\Backoffice\ServiceCategoryController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:service-category']
], function () {
    Route::controller(ServiceCategoryController::class)->group(function () {
        Route::put('/{serviceCategory}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{serviceCategory}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });

    Route::apiResource('/', ServiceCategoryController::class, ['parameters' => ['' => 'serviceCategory']]);
});