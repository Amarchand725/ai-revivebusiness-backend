<?php

use App\Http\Controllers\Api\Backoffice\BrandCategoryController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(BrandCategoryController::class)->group(function () {
        Route::put('/{brandCategory}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{brandCategory}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', BrandCategoryController::class, ['parameters' => ['' => 'brandCategory']]);
});