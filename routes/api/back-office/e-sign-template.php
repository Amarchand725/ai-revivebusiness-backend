<?php

use App\Http\Controllers\Api\Backoffice\ESignTemplateController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:e-sign-template']
], function () {
    Route::apiResource('/', ESignTemplateController::class, ['parameters' => ['' => 'e-sign-template']]);
});
