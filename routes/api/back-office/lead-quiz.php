<?php

use App\Http\Controllers\Api\Backoffice\LeadQuizController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:lead-quiz']
], function () {
    Route::controller(LeadQuizController::class)->group(function () {
        Route::put('/{leadQuiz}/restore', 'restore')->name('restore')->withTrashed();
        Route::delete('{leadQuiz}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', LeadQuizController::class, ['parameters' => ['' => 'leadQuiz']]);
});