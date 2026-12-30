<?php

use App\Http\Controllers\Api\Backoffice\MeetingController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:meeting']
], function () {
    Route::controller(MeetingController::class)->group(function () {
        Route::put('{meeting}/update-status', 'updateStatus')->name('update-status');
        Route::put('{meeting}/regenerate-event', 'regenerateGoogleEvent')->name('regenerate-event');
    });
    Route::apiResource('/', MeetingController::class, ['parameters' => ['' => 'meeting']]);
});