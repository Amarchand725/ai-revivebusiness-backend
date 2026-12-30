<?php

use App\Http\Controllers\Api\Customer\CustomerAuthController;
use App\Http\Middleware\CustomerGuardMiddleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::middleware('throttle:60,1')->group(function () {
    Route::post('login', [CustomerAuthController::class, 'login']);
});

Route::group(['middleware' => ['auth:sanctum', CustomerGuardMiddleware::class]], function () {
    Route::post('create', [CustomerAuthController::class, 'create']);
    Route::post('logout', [CustomerAuthController::class, 'logout']);
    Route::get('profile', [CustomerAuthController::class, 'profile']);
    Route::put('profile-update', [CustomerAuthController::class, 'updateProfile']);
});

Route::post('forgot-password', [CustomerAuthController::class, 'forgotPassword']);
Route::post('reset-password', [CustomerAuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->post('save-player-id', function (Request $request) {
    auth()->user()->update([
        'onesignal_player_id' => $request->onesignal_player_id,
    ]);

    return response()->json(['status' => true, 'message' => 'success']);
});
