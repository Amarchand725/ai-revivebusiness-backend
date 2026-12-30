<?php

use App\Http\Controllers\Api\Backoffice\TaskTemplateController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:task']
], function () {
    Route::controller(TaskTemplateController::class)->group(function () {
        Route::put('/{taskTemplate}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{taskTemplate}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', TaskTemplateController::class, ['parameters' => ['' => 'taskTemplate']]);
});