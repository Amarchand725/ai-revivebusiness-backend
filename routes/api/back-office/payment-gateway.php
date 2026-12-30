<?php

use App\Http\Controllers\Api\Backoffice\PaymentGatewayController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

// 'permission.actions:paymentGateway', 'record.access:paymentGateway'
Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(PaymentGatewayController::class)->group(function () {
        Route::put('/{paymentGateway}/restore', 'restore')->name('restore')->withTrashed();
        Route::post('export-csv', 'exportCsv')->name('export-csv');
        Route::delete('{paymentGateway}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });

    Route::apiResource('/', PaymentGatewayController::class, ['parameters' => ['' => 'paymentGateway']]);
});