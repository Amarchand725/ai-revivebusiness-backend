<?php

use App\Http\Controllers\Api\Backoffice\TaskCategoryController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:task-category']
], function () {
    Route::controller(TaskCategoryController::class)->group(function () {
        Route::put('/{taskCategory}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{taskCategory}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', TaskCategoryController::class, ['parameters' => ['' => 'taskCategory']]);
});