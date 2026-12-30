<?php

use App\Http\Controllers\Api\Backoffice\DbaController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:dba', 'record.access:dba']
], function () {
    Route::controller(DbaController::class)->group(function () {
        Route::put('/{dba}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('/{dba}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
        Route::delete('bulk-destroy', 'bulkDestroy')->name('bulk-destroy');
        Route::post('export-csv', 'exportCsv')->name('export-csv');
        Route::put('/{dba}/process-status', 'processStatus')->name('process-status');
        Route::put('/{dba}/status', 'status')->name('status');
        Route::put('/{dba}/reassign', 'reassign')->name('reassign');
        Route::get('/{dba}/equipment-log', 'equipmentLogs')->name('equipment-log');
    });

    Route::apiResource('/', DbaController::class, ['parameters' => ['' => 'dba']]);
});
