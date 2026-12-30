<?php

use App\Http\Controllers\Api\Customer\CountryController;
use Illuminate\Support\Facades\Route;

Route::group([
], function () {
    Route::controller(CountryController::class)->group(function () {
        Route::get('/{country}/states', 'countryStates')->name('countries.states');
    });
    Route::apiResource('/', CountryController::class, [
        'parameters' => ['' => 'country'],
        'only' => ['index', 'show'],
    ]);
});
