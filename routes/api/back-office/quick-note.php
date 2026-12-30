<?php

use App\Http\Controllers\Api\Backoffice\QuickNoteController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(QuickNoteController::class)->group(function () {
        Route::get('/{quickNote}/un-mark-as-pin', 'unmarkAsPin')->name('un-mark-as-pin');
        Route::get('/{quickNote}/mark-as-pin', 'markAsPin')->name('mark-as-pin');
        Route::get('/{quickNote}/unmark-as-complete', 'unmarkAsCompleted')->name('unmark-as-complete');
        Route::get('/{quickNote}/mark-as-complete', 'markAsCompleted')->name('mark-as-complete');
        Route::put('/{quickNote}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{quickNote}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', QuickNoteController::class, ['parameters' => ['' => 'quickNote']]);
});