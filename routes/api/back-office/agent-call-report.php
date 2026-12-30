<?php

use App\Http\Controllers\Api\Backoffice\AgentCallReportController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

// , 'permission.actions:agentCallReport', 'record.access:agentCallReport'
Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(AgentCallReportController::class)->group(function () {
        Route::put('/{agentCallReport}/restore', 'restore')->withTrashed();
        Route::delete('/{agentCallReport}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
        Route::delete('bulk-destroy', 'bulkDestroy')->name('bulk-destroy');
        Route::post('/import', 'import')->name('import');
        Route::get('/import/sample-file', 'sampleFile')->name('sample-file');
    });
    
    Route::apiResource('/', AgentCallReportController::class,  ['parameters' => ['' => 'agentCallReport']]);
});