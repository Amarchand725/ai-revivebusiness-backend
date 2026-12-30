<?php

use App\Http\Controllers\Api\Backoffice\CountryController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(CountryController::class)->group(function () {
        Route::get('/{country}/states', 'countryStates')->name('countries.states');
    });
    Route::apiResource('/', CountryController::class, ['parameters' => ['' => 'country']]);
});
