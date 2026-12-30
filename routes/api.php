<?php

use App\Http\Controllers\Api\Brand\LeadController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\GenericController;
use App\Http\Controllers\Api\Payment\NmiController;
use App\Http\Controllers\EsignatureWebhookController;
use App\Http\Middleware\AllowPaymentFraming;
use App\Http\Middleware\BrandAccessMiddleware;
use App\Http\Middleware\UserGuardMiddleware;

Route::get('/', [GenericController::class, 'apiPrefixRoute']);

Route::group(['prefix' => 'v1', 'middleware' => [BrandAccessMiddleware::class]], function () {
    Route::group(['prefix' => 'brands'], function () {
    });
});
Route::group(['prefix' => 'back-offices'], function () {
    Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class]], function () {
        Route::get('bankrupt-types', [GenericController::class, 'bankruptTypes']);
    });
});

// Public NMI payment routes (customer pays via the invoice link — bound by uuid).
// AllowPaymentFraming lets the brand websites embed the hosted invoice page.
Route::group(['prefix' => 'nmi', 'as' => 'nmi.', 'middleware' => [AllowPaymentFraming::class]], function () {
    Route::get('thank-you', [NmiController::class, 'thankYou'])->name('thank-you');
    Route::get('{invoice}/pay', [NmiController::class, 'show'])->name('pay');
    Route::post('{invoice}/process-payment', [NmiController::class, 'processPayment'])->name('process-payment');
    Route::get('{invoice}/get-form-data', [NmiController::class, 'getPaymentFormData'])->name('get-form-data');
    Route::post('webhook', [NmiController::class, 'webhook'])->middleware('webhook.signature:nmi')->name('webhook');
});

Route::group(['prefix' => 'brand', 'as' => 'brand.'], function () {
    Route::apiResource('lead', LeadController::class, [
        'parameters' => ['' => 'lead'],
        'only' => ['store', 'update'],
    ]);
});

//E-Signature webhooks
Route::prefix('webhook')->group(function () {
    Route::post('/esignature', [EsignatureWebhookController::class, 'handle'])->middleware('webhook.signature:esignature');
});
