<?php

use App\Http\Controllers\Api\Customer\OrderController;
use App\Http\Middleware\CustomerGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', CustomerGuardMiddleware::class]
], function () {
    Route::apiResource('/', OrderController::class, [
        'parameters' => ['' => 'order'],
        'only' => ['index', 'show'],
    ]);
});
