<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardCacheService
{
    private const VERSION_KEY = 'dashboard:generation';

    private const TTL_SECONDS = 30;

    public function remember(User $user, array $access, Request $request, callable $callback): array
    {
        $parameters = $request->validated();
        ksort($parameters);

        $key = 'dashboard:v1:'.$this->generation().':user:'.$user->getKey().':'.hash('sha256', json_encode([
            'access' => $access,
            'filters' => $parameters,
        ], JSON_THROW_ON_ERROR));

        return Cache::remember($key, self::TTL_SECONDS, $callback);
    }

    public function invalidateAfterCommit(): void
    {
        DB::afterCommit(function (): void {
            Cache::add(self::VERSION_KEY, 1);
            Cache::increment(self::VERSION_KEY);
        });
    }

    private function generation(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
