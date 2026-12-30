<?php

use App\Http\Controllers\Api\Backoffice\CustomerController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::post('/impersonate/leave', [CustomerController::class, 'leaveImpersonation'])
    ->middleware(['auth:sanctum', UserGuardMiddleware::class])
    ->name('impersonate.leave');

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:customer']
], function () {
    Route::controller(CustomerController::class)->group(function () {
        Route::put('/{customer}/restore', 'restore')->name('restore')->withTrashed();
        Route::put('{customer}/direct-permissions', 'syncDirectPermissions')->name('sync-direct-permissions');
        Route::delete('{customer}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
        Route::put('/{customer}/status', 'status')->name('status');
        Route::post('/{customer}/impersonate', 'impersonate')->name('impersonate');
    });

    Route::apiResource('/', CustomerController::class,  ['parameters' => ['' => 'customer']]);
});