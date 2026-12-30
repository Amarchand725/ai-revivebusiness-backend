<?php

use App\Http\Controllers\Api\Backoffice\LeadReportController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

// , 'permission.actions:lead-report'
Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(LeadReportController::class)->group(function () {
        Route::get('/clients_as_per_status', 'clientsAsPerStatus')->name('clients-as-per-status');
        Route::get('/export-report', 'salesInformation')->name('export-report');
        Route::get('/payment-summary', 'paymentSummary')->name('payment-summary');
        Route::apiResource('/', LeadReportController::class, ['parameters' => ['' => 'leadReport']]);
    });
});