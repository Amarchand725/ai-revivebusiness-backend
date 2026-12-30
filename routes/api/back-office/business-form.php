<?php

use App\Http\Controllers\Api\Backoffice\BusinessFormController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:business-form']
], function () {
    Route::controller(BusinessFormController::class)->group(function () {
        Route::put('/{businessForm}/restore', 'restore')->name('restore')->withTrashed();
    });
    Route::apiResource('/', BusinessFormController::class, ['parameters' => ['' => 'businessForm']]);
});