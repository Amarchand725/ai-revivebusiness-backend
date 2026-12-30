<?php

use App\Http\Controllers\Api\Frontoffice\Guest\BusinessController;
use App\Http\Controllers\Api\Frontoffice\Guest\DesignationController;
use App\Http\Controllers\Api\Frontoffice\Guest\IndustryController;
use App\Http\Controllers\Api\Frontoffice\Guest\LeadController;
use App\Http\Controllers\Api\Frontoffice\Guest\PackageController;
use App\Http\Controllers\Api\Frontoffice\Guest\StateController;
use App\Http\Controllers\Api\Frontoffice\Guest\ServiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('services')->as('services.')->group(function () {
    Route::get('/', [ServiceController::class, 'index'])->name('index');
});

Route::prefix('designations')->as('designations.')->group(function () {
    Route::get('/', [DesignationController::class, 'index'])->name('index');
});

Route::prefix('states')->as('states.')->group(function () {
    Route::get('/', [StateController::class, 'index'])->name('index');
});

Route::prefix('packages')->as('packages.')->group(function () {
    Route::get('/', [PackageController::class, 'index'])->name('index');
});

Route::prefix('industries')->as('industries.')->group(function () {
    Route::get('/', [IndustryController::class, 'index'])->name('index');
});

Route::prefix('businesses')->as('businesses.')->group(function () {
    Route::post('/send-email', [BusinessController::class, 'sendEmail'])->name('send-email');
    Route::post('/', [BusinessController::class, 'store'])->name('store');
});

Route::prefix('leads')->as('leads.')->group(function () {
    Route::post('/', [LeadController::class, 'store'])->name('store');
});