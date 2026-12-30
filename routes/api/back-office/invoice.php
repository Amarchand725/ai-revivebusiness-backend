<?php

use App\Http\Controllers\Api\Backoffice\InvoiceController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:invoice',]
], function () {
    Route::controller(InvoiceController::class)->group(function () {
        Route::put('/{invoice}/restore', 'restore')->name('restore')->withTrashed();
        Route::get('/{invoice}/generate-pdf', 'generatePDF')->name('generate-pdf');
        Route::delete('{invoice}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });

    Route::apiResource('/', InvoiceController::class, ['parameters' => ['' => 'invoice']]);
});
