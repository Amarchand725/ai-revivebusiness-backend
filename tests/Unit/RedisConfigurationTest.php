<?php

namespace Tests\Unit;

use Tests\TestCase;

class RedisConfigurationTest extends TestCase
{
    public function test_redis_cache_and_queue_connections_use_separate_redis_databases(): void
    {
        $this->assertSame('redis', config('cache.stores.redis.driver'));
        $this->assertSame('cache', config('cache.stores.redis.connection'));
        $this->assertSame('default', config('cache.stores.redis.lock_connection'));
        $this->assertSame('redis', config('queue.connections.redis.driver'));
        $this->assertSame('default', config('queue.connections.redis.connection'));
        $this->assertSame('database-uuids', config('queue.failed.driver'));
        $this->assertNotSame(
            config('database.redis.default.database'),
            config('database.redis.cache.database')
        );
    }

    public function test_redis_connections_have_bounded_timeouts_and_queue_blocking(): void
    {
        foreach (['default', 'cache'] as $connection) {
            $this->assertIsFloat(config("database.redis.{$connection}.timeout"));
            $this->assertGreaterThan(0, config("database.redis.{$connection}.timeout"));
            $this->assertIsFloat(config("database.redis.{$connection}.read_timeout"));
            $this->assertGreaterThan(0, config("database.redis.{$connection}.read_timeout"));
        }

        $this->assertIsInt(config('queue.connections.redis.block_for'));
        $this->assertGreaterThan(0, config('queue.connections.redis.block_for'));
        $this->assertGreaterThan(0, config('queue.connections.redis.retry_after'));
    }

    public function test_redis_check_fails_cleanly_when_phpredis_is_unavailable(): void
    {
        if (extension_loaded('redis')) {
            $this->markTestSkipped('This check covers runtimes without phpredis.');
        }

        $this->artisan('redis:check')
            ->expectsOutputToContain('The phpredis extension is not loaded')
            ->assertFailed();
    }
}
