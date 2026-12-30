<?php

use App\Http\Controllers\Api\Customer\ServiceStatePriceController;
use Illuminate\Support\Facades\Route;

Route::group([
], function () {
    Route::apiResource('/', ServiceStatePriceController::class, [
        'parameters' => ['' => 'serviceStatePrice'],
        'only' => ['index', 'show'],
    ]);
});
