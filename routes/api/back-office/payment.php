<?php

use App\Http\Controllers\Api\Backoffice\PaymentController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:payment']], function () {
    Route::controller(PaymentController::class)->group(function () {
        Route::put('/{payment}/status', 'updateStatus')->name('status');
    });
    Route::apiResource('/', PaymentController::class, ['parameters' => ['' => 'payment']]);
});