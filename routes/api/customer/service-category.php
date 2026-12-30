<?php

use App\Http\Controllers\Api\Customer\ServiceCategoryController;
use App\Http\Middleware\CustomerGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', CustomerGuardMiddleware::class]
], function () {
    Route::apiResource('/', ServiceCategoryController::class, [
        'parameters' => ['' => 'serviceCategory'],
        'only' => ['index', 'show'],
    ]);
});
