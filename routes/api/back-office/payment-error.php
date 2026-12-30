<?php

use App\Http\Controllers\Api\Backoffice\PaymentErrorController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:payment-error'],
], function () {
    Route::controller(PaymentErrorController::class)->group(function () {
        // Main CRUD routes (index, store, show, update, destroy)
        Route::apiResource('/', PaymentErrorController::class, ['parameters' => ['' => 'paymentError']]);
    });
});