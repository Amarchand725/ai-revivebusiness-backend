<?php

use App\Http\Controllers\Api\Backoffice\InvoiceController;
use App\Http\Controllers\Api\Backoffice\OrderController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:order']
], function () {
    Route::controller(InvoiceController::class)->group(function () {
        Route::get('/{order}/invoices', 'orderInvoices')->name('invoices.index');
        Route::post('/{order}/invoices', 'storeOrderInvoice')->name('invoices.store');
    });
    Route::controller(OrderController::class)->group(function () {
        Route::put('/{order}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{order}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', OrderController::class, ['parameters' => ['' => 'order']]);
});