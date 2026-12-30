<?php

use App\Http\Controllers\Api\Backoffice\LeadController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;
// , 'record.access:lead'
Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:lead', 'record.access:lead'],
], function () {
    Route::controller(LeadController::class)->group(function () {
        Route::put('/{lead}/restore', 'restore')->name('leads.restore')->withTrashed();
        Route::post('/export-csv', 'exportCsv')->name('leads.export-csv');
        Route::delete('/{lead}/permanently-destroy', 'permanentlyDestroy')->name('leads.permanently-destroy')->withTrashed();
        Route::put('/{lead}/update-status', 'updateStatus')->name('leads.update-status');
        Route::post('/{lead}/assign-user', 'assignUser')->name('leads.assign-user');
        Route::get('/{lead}/assigned-users', 'assignUsers')->name('leads.assigned-users');
        Route::post('/download', 'download')->name('leads.download');

        Route::post('/import', 'import')->name('leads.import');
        Route::get('/import/sample-file', 'sampleFile')->name('leads.sample-file');

        // Main CRUD routes (index, store, show, update, destroy)
        Route::apiResource('/', LeadController::class, ['parameters' => ['' => 'lead']]);
    });
});
