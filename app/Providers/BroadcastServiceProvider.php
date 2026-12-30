<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // This enables /broadcasting/auth
        // Broadcast::routes([
        //     'middleware' => ['auth:api']// OR auth:api / auth:jwt
        // ]);
        Broadcast::routes([
            'middleware' => [
                'web',
                'auth:sanctum',
                \App\Http\Middleware\UserGuardMiddleware::class,
            ],
        ]);

        require base_path('routes/channels.php');
    }
}