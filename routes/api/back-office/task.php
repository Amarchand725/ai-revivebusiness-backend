<?php

use App\Http\Controllers\Api\Backoffice\TaskController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:task']
], function () {
    Route::controller(TaskController::class)->group(function () {
        Route::put('/{task}/restore', 'restore')->name('restore')->withTrashed();
    });
    Route::apiResource('/', TaskController::class, ['parameters' => ['' => 'task']]);
});