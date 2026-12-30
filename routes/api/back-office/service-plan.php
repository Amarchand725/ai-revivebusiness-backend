<?php

use App\Http\Controllers\Api\Backoffice\ServicePlanController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:service-plan']
], function () {
    Route::controller(ServicePlanController::class)->group(function () {
        Route::put('/{servicePlan}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{servicePlan}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });

    Route::apiResource('/', ServicePlanController::class, ['parameters' => ['' => 'servicePlan']]);
});