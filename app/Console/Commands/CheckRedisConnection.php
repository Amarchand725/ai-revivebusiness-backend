<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Throwable;

class CheckRedisConnection extends Command
{
    protected $signature = 'redis:check';

    protected $description = 'Verify Redis connectivity, cache read/write access, and queue access without changing queued jobs';

    public function handle(): int
    {
        if (config('database.redis.client') !== 'phpredis') {
            $this->error('Unsupported Redis client. This deployment uses phpredis.');

            return self::FAILURE;
        }

        if (! extension_loaded('redis')) {
            $this->error('The phpredis extension is not loaded for this PHP runtime. See the Redis installation guide.');

            return self::FAILURE;
        }

        $successful = $this->check('default connection', function (): void {
            Redis::connection('default')->ping();
        });

        $successful = $this->check('cache connection', function (): void {
            Redis::connection('cache')->ping();
        }) && $successful;

        $cacheKey = 'redis-check:'.Str::uuid();
        $successful = $this->check('cache read/write', function () use ($cacheKey): void {
            try {
                Cache::store('redis')->put($cacheKey, 'ok', 10);

                if (Cache::store('redis')->get($cacheKey) !== 'ok') {
                    throw new \RuntimeException('Cache verification value did not match.');
                }
            } finally {
                Cache::store('redis')->forget($cacheKey);
            }
        }) && $successful;

        $successful = $this->check('queue connection', function (): void {
            Queue::connection('redis')->size();
        }) && $successful;

        if (! $successful) {
            $this->error('Redis verification failed. Review the application log for the failed check; credentials are not logged.');

            return self::FAILURE;
        }

        $this->info('Redis default, cache, and queue checks passed. No jobs were dispatched.');

        return self::SUCCESS;
    }

    private function check(string $name, callable $callback): bool
    {
        try {
            $callback();
            $this->info("{$name}: OK");

            return true;
        } catch (Throwable $exception) {
            $exceptionClass = $exception::class;
            Log::error('Redis infrastructure check failed.', [
                'check' => $name,
                'exception' => $exceptionClass,
            ]);
            $this->error($name.': FAILED ('.$exceptionClass.')');

            return false;
        }
    }
}
