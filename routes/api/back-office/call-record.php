<?php

use App\Http\Controllers\Api\Backoffice\CallRecordController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(CallRecordController::class)->group(function () {
        Route::put('/{callrecord}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{callrecord}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', CallRecordController::class, ['parameters' => ['' => 'callrecord']]);
});