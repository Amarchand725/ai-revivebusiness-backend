<?php

use App\Http\Controllers\Api\Customer\AttachmentController;
use App\Http\Middleware\CustomerGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', CustomerGuardMiddleware::class],
], function () {
    Route::delete('/{attachment}/permanently-destroy', [AttachmentController::class, 'permanentlyDestroy'])->name('permanently-destroy')->withTrashed();
    Route::post('/download', [AttachmentController::class, 'download'])->name('download');
    Route::post('/attach-order', [AttachmentController::class, 'attachOrder'])->name('attach-order');

    Route::apiResource('/', AttachmentController::class, [
        'parameters' => ['' => 'attachment'],
        'only' => ['store', 'update'],
    ]);
});
