<?php

namespace Tests\Performance;

use App\Http\Controllers\Api\Backoffice\DashboardController;
use App\Http\Requests\DashboardRequest;
use App\Jobs\SendEmailJob;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\DashboardAccessService;
use App\Services\DashboardCacheService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

/**
 * Run explicitly, never as part of the normal regression suite:
 * php vendor/phpunit/phpunit/phpunit tests/Performance/RedisPerformanceBenchmark.php
 */
class RedisPerformanceBenchmark extends TestCase
{
    private int $iterations = 25;

    private int $queries = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        Config::set('queue.default', 'sync');
        Config::set('broadcasting.default', 'null');
        Config::set('mail.default', 'array');
        DB::purge('sqlite');
        $this->createSchema();
        $this->seedDashboard();
        DB::listen(function (): void {
            $this->queries++;
        });
        Mail::fake();
    }

    public function test_measure_performance(): void
    {
        $user = new User;
        $user->id = 1;
        $user->name = 'Benchmark User';
        $user->email = 'benchmark@example.test';
        User::withoutEvents(fn (): bool => $user->save());
        $notificationRows = [];
        for ($i = 0; $i < 50; $i++) {
            $notificationRows[] = [
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => SystemNotification::class,
                'notifiable_type' => $user->getMorphClass(),
                'notifiable_id' => $user->id,
                'data' => json_encode(['title' => 'Benchmark', 'message' => 'Unread notification']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('notifications')->insert($notificationRows);
        \Laravel\Sanctum\Sanctum::actingAs($user, ['guard:user']);
        $request = Request::create('/dashboard', 'GET');
        $cache = new DashboardCacheService;
        $controller = new DashboardController(
            Mockery::mock(DashboardAccessService::class),
            $cache
        );
        $access = ['type' => 'personal-sales', 'scope' => 'self'];

        $cacheRequest = Mockery::mock(DashboardRequest::class);
        $cacheRequest->shouldReceive('validated')->andReturn([]);
        $cacheRequest->shouldReceive('user')->andReturn($user);
        $cacheRequest->shouldReceive('__get')->andReturn(null);

        // Warm application/bootstrap paths before recording samples.
        $controller->salesLeadDashboard($user, $request, teamScope: false);

        $misses = $this->measure(function () use ($controller, $user, $request): void {
            $result = $controller->salesLeadDashboard($user, $request, teamScope: false);
            json_encode($result, JSON_THROW_ON_ERROR);
        }, function (): void {
            $this->queries = 0;
        });

        $cache->remember($user, $access, $cacheRequest, fn (): array => []);
        Cache::flush();
        $hits = $this->measure(function () use ($cache, $controller, $user, $cacheRequest, $request, $access): void {
            $result = $cache->remember(
                $user,
                $access,
                $cacheRequest,
                fn (): array => $controller->salesLeadDashboard($user, $request, teamScope: false)
            );
            json_encode($result, JSON_THROW_ON_ERROR);
        }, function () use ($cache, $controller, $user, $cacheRequest, $request, $access): void {
            $cache->remember(
                $user,
                $access,
                $cacheRequest,
                fn (): array => $controller->salesLeadDashboard($user, $request, teamScope: false)
            );
            $this->queries = 0;
        });

        $unreadApi = $this->measure(function (): void {
            $this->getJson('/api/back-offices/notifications/unread')->getContent();
        });
        $unreadApi['response_bytes'] = strlen(
            $this->getJson('/api/back-offices/notifications/unread')->getContent()
        );

        $this->assertSame(0, $hits['query_counts'][0]);
        $this->assertGreaterThan(0, $misses['query_counts'][0]);

        Config::set('queue.default', 'sync');
        $syncEmail = $this->measure(function (): void {
            (new SendEmailJob('benchmark@example.test', 'Benchmark', 'unused'))->handle();
        });

        Config::set('queue.default', 'database');
        $queuedEmail = $this->measure(function (): void {
            SendEmailJob::dispatch('benchmark@example.test', 'Benchmark', 'unused');
        }, function (): void {
            DB::table('jobs')->delete();
        });

        $emailWorker = $this->measure(function (): void {
            SendEmailJob::dispatch('benchmark@example.test', 'Benchmark', 'unused');
            Artisan::call('queue:work', [
                'connection' => 'database',
                '--once' => true,
                '--queue' => 'emails',
                '--tries' => 1,
                '--sleep' => 0,
            ]);
        }, function (): void {
            DB::table('jobs')->delete();
        });

        Config::set('queue.default', 'sync');
        $syncNotification = $this->measure(function () use ($user): void {
            Notification::send($user, new SystemNotification(
                'Benchmark task',
                'Task assignment benchmark',
                null,
                'added_to_task'
            ));
        });

        Config::set('queue.default', 'database');
        $queuedNotification = $this->measure(function () use ($user): void {
            Notification::send($user, new SystemNotification(
                'Benchmark task',
                'Task assignment benchmark',
                null,
                'added_to_task'
            ));
        }, function (): void {
            DB::table('jobs')->delete();
        });

        $notificationWorker = $this->measure(function () use ($user): void {
            Notification::send($user, new SystemNotification(
                'Benchmark task',
                'Task assignment benchmark',
                null,
                'added_to_task'
            ));
            Artisan::call('queue:work', [
                'connection' => 'database',
                '--once' => true,
                '--queue' => 'notifications',
                '--tries' => 1,
                '--sleep' => 0,
            ]);
        }, function (): void {
            DB::table('jobs')->delete();
        });

        $results = [
            'timestamp_utc' => now()->toIso8601String(),
            'runtime' => [
                'php' => PHP_VERSION,
                'os' => PHP_OS_FAMILY,
                'database' => 'SQLite :memory:',
                'cache' => 'array',
                'queue' => 'sync and database',
                'mail' => 'fake; no SMTP delivery',
                'broadcast' => 'null; no Reverb connection',
                'iterations_per_measurement' => $this->iterations,
                'seed' => ['leads' => 250, 'status_logs' => 250, 'meetings' => 100, 'orders' => 100],
            ],
            'unread_notifications_api' => $unreadApi,
            'dashboard_controller' => [
                'uncached' => $misses,
                'array_cache_hit' => $hits,
            ],
            'email_job' => [
                'direct_handle_fake_mailer' => $syncEmail,
                'database_dispatch_caller' => $queuedEmail,
                'database_dispatch_and_worker_fake_mailer' => $emailWorker,
            ],
            'notification' => [
                'sync_delivery_fake_mail_null_broadcast' => $syncNotification,
                'database_dispatch_caller' => $queuedNotification,
                'database_dispatch_and_worker_fake_mail_null_broadcast' => $notificationWorker,
            ],
        ];

        $path = base_path('../docs/project-upgrade/redis/07-performance-measurements.json');
        file_put_contents($path, json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->assertFileExists($path);
        fwrite(STDOUT, PHP_EOL.json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
    }

    private function measure(callable $operation, ?callable $beforeEach = null): array
    {
        $milliseconds = [];
        $queryCounts = [];
        for ($i = 0; $i < $this->iterations; $i++) {
            if ($beforeEach) $beforeEach();
            $queryStart = $this->queries;
            $start = hrtime(true);
            $operation();
            $milliseconds[] = (hrtime(true) - $start) / 1_000_000;
            $queryCounts[] = $this->queries - $queryStart;
        }

        return [
            'timing_ms' => $this->statistics($milliseconds),
            'query_counts' => $queryCounts,
            'query_count_median' => $this->median($queryCounts),
        ];
    }

    private function statistics(array $samples): array
    {
        sort($samples);
        return [
            'min' => round(min($samples), 3),
            'median' => round($this->median($samples), 3),
            'mean' => round(array_sum($samples) / count($samples), 3),
            'p95' => round($samples[(int) ceil(count($samples) * 0.95) - 1], 3),
            'max' => round(max($samples), 3),
        ];
    }

    private function median(array $samples): float
    {
        sort($samples);
        $count = count($samples);
        $middle = intdiv($count, 2);
        return $count % 2 ? $samples[$middle] : ($samples[$middle - 1] + $samples[$middle]) / 2;
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->unsignedBigInteger('status_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('statuses', function (Blueprint $table): void {
            $table->id();
            $table->string('model')->nullable();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('author_id');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('log_entity_statuses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('model_id');
            $table->string('model_type');
            $table->unsignedBigInteger('status_id');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('meetings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('status_id');
            $table->timestamps();
        });
        Schema::create('meeting_users', function (Blueprint $table): void {
            $table->unsignedBigInteger('meeting_id');
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('lead_id');
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    private function seedDashboard(): void
    {
        $statuses = [];
        foreach (['New Lead', 'In Process', 'Approved'] as $name) {
            $statuses[] = ['model' => 'Lead', 'name' => $name, 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (['Upcoming', 'Completed', 'Missed', 'Rescheduled'] as $name) {
            $statuses[] = ['model' => 'Meeting', 'name' => $name, 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('statuses')->insert($statuses);

        $leads = [];
        $logs = [];
        for ($i = 1; $i <= 250; $i++) {
            $leads[] = ['id' => $i, 'author_id' => 1, 'created_at' => now(), 'updated_at' => now()];
            $logs[] = [
                'model_id' => $i,
                'model_type' => 'Lead',
                'status_id' => ($i % 3) + 1,
                'created_at' => now(),
            ];
        }
        DB::table('leads')->insert($leads);
        DB::table('log_entity_statuses')->insert($logs);

        $meetings = [];
        $meetingUsers = [];
        for ($i = 1; $i <= 100; $i++) {
            $meetings[] = ['id' => $i, 'status_id' => 4 + ($i % 4), 'created_at' => now(), 'updated_at' => now()];
            $meetingUsers[] = ['meeting_id' => $i, 'user_id' => 1];
        }
        DB::table('meetings')->insert($meetings);
        DB::table('meeting_users')->insert($meetingUsers);

        $orders = [];
        for ($i = 1; $i <= 100; $i++) {
            $orders[] = [
                'lead_id' => $i,
                'status' => $i % 2 ? 'paid' : 'partial',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('orders')->insert($orders);
    }
}
