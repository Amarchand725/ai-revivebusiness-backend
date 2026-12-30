<?php

use App\Http\Controllers\Api\Backoffice\TaskCommentController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:task-comment']
], function () {
    Route::controller(TaskCommentController::class)->group(function () {
        Route::put('/{taskComment}/restore', 'restore')->name('restore')->withTrashed();
    });
    Route::apiResource('/', TaskCommentController::class, ['parameters' => ['' => 'taskComment']]);
});