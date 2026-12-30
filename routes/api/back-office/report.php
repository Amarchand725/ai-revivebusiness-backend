<?php

use App\Http\Controllers\Api\Backoffice\ReportController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:report']], function () {
    Route::controller(ReportController::class)->group(function () {
        Route::get('/calls_counter_summary', 'callsCounterSummary')->name('calls_counter_summary');
        Route::get('/leads_comments', 'leadsComments')->name('leads_comments');
        Route::get('/calls_counter/export', 'callsCounterExport')->name('calls_counter.export');
    });
});
