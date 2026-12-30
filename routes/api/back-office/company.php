<?php

use App\Http\Controllers\Api\Backoffice\CompanyController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:company']
], function () {
    Route::controller(CompanyController::class)->group(function () {
        Route::put('/{company}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{company}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', CompanyController::class, ['parameters' => ['' => 'company']]);
});