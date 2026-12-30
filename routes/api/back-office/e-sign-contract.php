<?php

use App\Http\Controllers\Api\Backoffice\ESignContractController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:eSignContract']
], function () {
    Route::controller(ESignContractController::class)->group(function () {
        Route::post('{eSignContract}/resend_sign_request', 'reSendSignRequest')->name('resend_sign_request');
        Route::post('{eSignContract}/generate_pdf_preview', 'generatePdfPreview')->name('generate_pdf_preview');
    });
    Route::apiResource('/', ESignContractController::class, ['parameters' => ['' => 'eSignContract']]);
});
