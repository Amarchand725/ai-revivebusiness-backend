<?php

use App\Http\Controllers\Api\Backoffice\SubscriptionController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class]], function () {
    Route::apiResource('/', SubscriptionController::class, ['parameters' => ['' => 'subscription']])
        ->middleware('permission:subscription');
});