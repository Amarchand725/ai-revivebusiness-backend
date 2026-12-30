<?php

use App\Http\Controllers\Api\Backoffice\AttachmentController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class],
], function () {
    Route::delete('/{attachment}/permanently-destroy', [AttachmentController::class, 'permanentlyDestroy'])->name('permanently-destroy')->withTrashed();
    Route::put('/{attachment}/restore', [AttachmentController::class, 'restore'])->withTrashed();
    Route::post('/download', [AttachmentController::class, 'download'])->name('download');
    Route::apiResource('/', AttachmentController::class, ['parameters' => ['' => 'attachment']]);
});

Route::post('uploads/store', [AttachmentController::class, 'store'])->name('uploads.store');    