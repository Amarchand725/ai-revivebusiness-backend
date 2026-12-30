<?php

use App\Http\Controllers\Api\Customer\ServiceController;
use Illuminate\Support\Facades\Route;

Route::group([
], function () {
    Route::apiResource('/', ServiceController::class, [
        'parameters' => ['' => 'service'],
        'only' => ['index', 'show'],
    ]);
});
