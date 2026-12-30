<?php

use App\Http\Controllers\Api\Backoffice\NmiController;
use App\Http\Controllers\Api\Backoffice\PaymentPageController;
use Illuminate\Support\Facades\Route;

Route::prefix('nmi')->name('nmi.')->group(function () {
    Route::controller(NmiController::class)->group(function () {
        Route::post('/', 'webhook')->middleware('webhook.signature:nmi')->name('webhook');
        Route::post('/charge', 'charge')->middleware('throttle:6,1')->name('charge');
    });

    Route::post('get-payment-page', [PaymentPageController::class, 'index'])->middleware('throttle:6,1');
});