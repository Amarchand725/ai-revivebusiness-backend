<?php

use App\Http\Controllers\Api\Customer\ServiceFormController;
use App\Http\Middleware\CustomerGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', CustomerGuardMiddleware::class]
], function () {
    Route::apiResource('/', ServiceFormController::class, [
        'parameters' => ['' => 'serviceForm'],
        'only' => ['show'],
    ]);
});