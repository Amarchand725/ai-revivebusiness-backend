<?php

use App\Http\Controllers\Api\Backoffice\TaskTypeController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:task-type']
], function () {
    Route::controller(TaskTypeController::class)->group(function () {
        Route::put('/{taskType}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{taskType}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', TaskTypeController::class, ['parameters' => ['' => 'taskType']]);
});