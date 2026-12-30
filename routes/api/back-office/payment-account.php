<?php

use App\Http\Controllers\Api\Backoffice\PaymentAccountController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:payment-account']
], function () {
    Route::controller(PaymentAccountController::class)->group(function () {
        Route::put('/{paymentAccount}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{paymentAccount}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', PaymentAccountController::class, ['parameters' => ['' => 'paymentAccount']]);
});
