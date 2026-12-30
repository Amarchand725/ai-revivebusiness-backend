<?php

use App\Http\Controllers\Api\Backoffice\ManufacturerController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::apiResource('/', ManufacturerController::class, ['parameters' => ['' => 'manufacturer']]);
});
