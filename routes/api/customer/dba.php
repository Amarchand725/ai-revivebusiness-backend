<?php

use App\Http\Controllers\Api\Customer\DbaController;
use App\Http\Middleware\CustomerGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', CustomerGuardMiddleware::class]
], function () {
    Route::apiResource('/', DbaController::class, [
        'parameters' => ['' => 'dba'],
        'only' => ['index', 'store', 'show', 'update'],
    ]);
});
