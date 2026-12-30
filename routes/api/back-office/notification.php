<?php

use App\Http\Controllers\Api\Backoffice\NotificationController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(NotificationController::class)->group(function () {
        Route::get('/unread', 'unread')->name('unread');
        Route::get('mark-all-read', 'markAllRead')->name('mark-all-read');
        Route::get('latest/{notification}', 'latest')->name('latest');
    });

    Route::apiResource('/', NotificationController::class, ['parameters' => ['' => 'notification']]);
});