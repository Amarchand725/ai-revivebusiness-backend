<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeveloperController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('services', function(){
    return App\Models\Service::get(['name'])->toArray();
});

Route::get('/email_demo', [DeveloperController::class, 'emailDemo']);

Route::post('/custom_invoice_generate', [DeveloperController::class, 'custom_invoice_generate'])
    ->middleware(['auth:sanctum', 'role:Admin'])
    ->name('custom_invoice_generate');

/*
 * The DeveloperController migration routes used to live here, unauthenticated:
 * /get_users, /inserting_data, /deleting_data, /update_created_at, /send_email,
 * /load_invoice_email, /generateOrderNumber. Anyone who knew a URL could delete
 * records or send mail, so they are gone. The one still needed became a command:
 *
 *     php artisan orders:generate-numbers
 */

Route::get('/{any}', function () {
    abort(404);
})->where('any', '(\.env|\.git|storage/.*)');
