<?php

use App\Http\Controllers\Api\Backoffice\DashboardController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class]], function () {
    Route::get('/', [DashboardController::class, 'index']);
});
