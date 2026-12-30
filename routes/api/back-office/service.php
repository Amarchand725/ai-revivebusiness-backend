<?php

use App\Http\Controllers\Api\Backoffice\ServiceController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:service']
], function () {
    Route::controller(ServiceController::class)->group(function () {
        Route::put('/{service}/restore', 'restore')->name('restore')->withTrashed();
        Route::put('/{service}/is-approve', 'approve')->name('is-approve');
        Route::delete('{service}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', ServiceController::class, ['parameters' => ['' => 'service']]);
});