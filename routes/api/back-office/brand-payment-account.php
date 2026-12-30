<?php

use App\Http\Controllers\Api\Backoffice\BrandPaymentAccountController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class]], function () {
    Route::apiResource('/', BrandPaymentAccountController::class, ['parameters' => ['' => 'brandPaymentAccount']])
        ->middleware('permission:brandPaymentAccount');
});