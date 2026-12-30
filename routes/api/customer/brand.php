<?php

use App\Http\Controllers\Api\Brand\LeadController as BrandLeadController;
use App\Http\Middleware\CustomerGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    // 'middleware' => ['auth:sanctum', CustomerGuardMiddleware::class]
], function () {
    Route::apiResource('/', BrandLeadController::class, [
        'parameters' => ['' => 'lead'],
        'only' => ['store', 'update'],
    ]);
});
