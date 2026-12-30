<?php

use App\Http\Controllers\Api\Backoffice\ShareableLinkController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:shareable-link']
], function () {
    Route::controller(ShareableLinkController::class)->group(function () {
        Route::put('/{shareableLink}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{shareableLink}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', ShareableLinkController::class, ['parameters' => ['' => 'shareableLink']]);
});