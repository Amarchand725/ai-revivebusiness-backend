<?php

use App\Http\Controllers\Api\Backoffice\BrandController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(BrandController::class)->group(function () {
        Route::put('/{brand}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{brand}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', BrandController::class, ['parameters' => ['' => 'brand']]);
});