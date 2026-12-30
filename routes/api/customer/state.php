<?php

use App\Http\Controllers\Api\Customer\StateController;
use Illuminate\Support\Facades\Route;

Route::group([
], function () {
    Route::apiResource('/', StateController::class, [
        'parameters' => ['' => 'state'],
        'only' => ['index', 'show'],
    ]);
});
