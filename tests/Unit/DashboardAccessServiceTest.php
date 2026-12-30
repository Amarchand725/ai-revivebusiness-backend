<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\DashboardAccessService;
use Tests\TestCase;

class DashboardAccessServiceTest extends TestCase
{
    public function test_full_access_gets_company_scope(): void
    {
        $user = $this->createMock(User::class);
        $user->method('hasFullAccess')->willReturn(true);

        $this->assertSame(
            ['type' => 'company', 'scope' => 'all'],
            app(DashboardAccessService::class)->for($user)
        );
    }

    public function test_permission_selects_profile_without_role_changes(): void
    {
        $user = $this->createMock(User::class);
        $user->method('hasFullAccess')->willReturn(false);
        $user->method('can')->willReturnCallback(
            fn (string $permission) => $permission === 'dashboard-view-personal-closer'
        );

        $this->assertSame(
            ['type' => 'personal-closer', 'scope' => 'self'],
            app(DashboardAccessService::class)->for($user)
        );
    }

    public function test_existing_role_remains_a_default_profile(): void
    {
        $user = $this->createMock(User::class);
        $user->method('hasFullAccess')->willReturn(false);
        $user->method('can')->willReturn(false);
        $user->method('hasRole')->willReturnCallback(
            fn (array $roles) => in_array('Sales lead', $roles, true)
        );

        $this->assertSame(
            ['type' => 'team-sales', 'scope' => 'team'],
            app(DashboardAccessService::class)->for($user)
        );
    }

    public function test_unknown_role_gets_self_scoped_minimal_dashboard(): void
    {
        $user = $this->createMock(User::class);
        $user->method('hasFullAccess')->willReturn(false);
        $user->method('can')->willReturn(false);
        $user->method('hasRole')->willReturn(false);

        $this->assertSame(
            ['type' => 'dba', 'scope' => 'self'],
            app(DashboardAccessService::class)->for($user)
        );
    }
}
