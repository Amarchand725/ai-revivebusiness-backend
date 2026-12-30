<?php

use App\Http\Controllers\Api\Backoffice\IssueController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class],
], function () {
    Route::controller(IssueController::class)->group(function () {
        Route::put('/{issue}/restore', 'restore')->name('issues.restore')->withTrashed();
        Route::post('/export-csv', 'exportCsv')->name('issues.export-csv');
        Route::delete('/{issue}/permanently-destroy', 'permanentlyDestroy')->name('issues.permanently-destroy')->withTrashed();
        Route::put('/{issue}/update-status', 'updateStatus')->name('issues.update-status');
        Route::post('/{issue}/assign-user', 'assignUser')->name('issues.assign-user');
        Route::get('/{issue}/assigned-users', 'assignUsers')->name('issues.assigned-users');

        // Main CRUD routes (index, store, show, update, destroy)
        Route::apiResource('/', IssueController::class, ['parameters' => ['' => 'issue']]);
    });
});