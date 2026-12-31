<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\DashboardCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Mockery;
use Tests\TestCase;

class DashboardCacheServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('cache.default', 'array');
        Cache::flush();
    }

    public function test_dashboard_cache_is_isolated_by_user_access_and_filters(): void
    {
        $service = new DashboardCacheService();
        $access = ['type' => 'personal-sales', 'scope' => 'self'];
        $calls = 0;
        $callback = function () use (&$calls): array {
            return ['calculation' => ++$calls];
        };

        $firstUser = $this->user(10);
        $secondUser = $this->user(20);
        $request = $this->request(['date_from' => '2026-12-01']);
        $otherRequest = $this->request(['date_from' => '2026-11-01']);

        $this->assertSame(['calculation' => 1], $service->remember($firstUser, $access, $request, $callback));
        $this->assertSame(['calculation' => 1], $service->remember($firstUser, $access, $request, $callback));
        $this->assertSame(['calculation' => 2], $service->remember($secondUser, $access, $request, $callback));
        $this->assertSame(['calculation' => 3], $service->remember(
            $firstUser,
            ['type' => 'team-sales', 'scope' => 'team'],
            $request,
            $callback
        ));
        $this->assertSame(['calculation' => 4], $service->remember($firstUser, $access, $otherRequest, $callback));
        $this->assertSame(4, $calls);
    }

    public function test_model_change_generation_invalidates_cached_dashboard_and_ttl_bounds_staleness(): void
    {
        $service = new DashboardCacheService();
        $user = $this->user(10);
        $request = $this->request(['date_from' => '2026-12-01']);
        $calls = 0;
        $callback = function () use (&$calls): array {
            return ['calculation' => ++$calls];
        };

        $service->remember($user, ['type' => 'dba', 'scope' => 'self'], $request, $callback);
        $service->invalidateAfterCommit();
        $service->remember($user, ['type' => 'dba', 'scope' => 'self'], $request, $callback);
        $this->assertSame(2, $calls);

        $this->travel(31)->seconds();
        $service->remember($user, ['type' => 'dba', 'scope' => 'self'], $request, $callback);
        $this->assertSame(3, $calls);
    }

    private function user(int $id): User
    {
        $user = new User();
        $user->id = $id;

        return $user;
    }

    private function request(array $parameters): Request
    {
        $request = Mockery::mock(Request::class);
        $request->shouldReceive('validated')->andReturn($parameters);

        return $request;
    }
}
