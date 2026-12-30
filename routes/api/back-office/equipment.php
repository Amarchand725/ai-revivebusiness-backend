<?php

use App\Http\Controllers\Api\Backoffice\EquipmentController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(EquipmentController::class)->group(function () {
        Route::put('/{equipment}/restore', 'restore')->name('restore')->withTrashed();
        Route::put('/{equipment}/status', 'status')->name('status');
        Route::get('/{equipment}/equipment-logs', 'equipmentLogs')->name('equipment-logs');
        Route::get('/merchant-equipments', 'merchantEquipments')->name('merchant-equipments');
        Route::get('/all-equipments', 'allEquipments')->name('all-equipments');
    });

    Route::apiResource('/', EquipmentController::class, ['parameters' => ['' => 'equipment']]);
});
