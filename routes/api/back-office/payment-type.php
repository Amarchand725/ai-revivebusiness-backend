<?php

use App\Http\Controllers\Api\Backoffice\PaymentTypeController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(PaymentTypeController::class)->group(function () {
        Route::put('/{paymentType}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{paymentType}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', PaymentTypeController::class, ['parameters' => ['' => 'paymentType']]);
});