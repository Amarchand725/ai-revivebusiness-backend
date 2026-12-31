<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HorizonConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
    }

    public function test_horizon_monitors_all_application_queues_with_bounded_workers(): void
    {
        $this->assertTrue(class_exists(\Laravel\Horizon\Horizon::class));
        $this->assertSame(
            ['emails', 'notifications', 'default'],
            config('horizon.defaults.supervisor-1.queue')
        );
        $this->assertSame(4, config('horizon.defaults.supervisor-1.tries'));
        $this->assertSame(60, config('horizon.defaults.supervisor-1.timeout'));
        $this->assertSame(6, config('horizon.environments.production.supervisor-1.maxProcesses'));
        $this->assertArrayHasKey('redis:emails', config('horizon.waits'));
        $this->assertArrayHasKey('redis:notifications', config('horizon.waits'));
    }

    public function test_horizon_dashboard_requires_authentication_and_admin_role(): void
    {
        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->softDeletes();
        });

        $this->assertContains('auth:sanctum', config('horizon.middleware'));
        $this->assertContains('can:viewHorizon', config('horizon.middleware'));

        $admin = new User;
        $admin->setRelation('roles', collect([new Role(['name' => 'Admin'])]));
        $ordinaryUser = new User;
        $ordinaryUser->setRelation('roles', collect());

        $this->assertTrue(Gate::forUser($admin)->allows('viewHorizon'));
        $this->assertFalse(Gate::forUser($ordinaryUser)->allows('viewHorizon'));
        $this->assertFalse(Gate::allows('viewHorizon'));
    }

    public function test_horizon_dashboard_rejects_an_unauthenticated_request_even_in_local_testing(): void
    {
        $this->getJson('/horizon')->assertUnauthorized();
    }
}
