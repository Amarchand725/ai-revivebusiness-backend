<?php

use App\Http\Controllers\Api\Backoffice\StateController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::apiResource('/', StateController::class, ['parameters' => ['' => 'state']]);
});