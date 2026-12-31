<?php

namespace Tests\Unit;

use App\Helpers\EmailHelper;
use App\Jobs\SendEmailJob;
use App\Jobs\SendInvoicePaidEmailJob;
use App\Jobs\SendOneSignalJob;
use App\Models\Task;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class RedisQueueWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('cache.default', 'array');
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
    }

    public function test_paid_invoice_email_is_dispatched_after_commit_without_changing_payment_work(): void
    {
        Bus::fake();

        EmailHelper::emailSender(['id' => 42, 'email' => 'client@example.test']);

        Bus::assertDispatched(SendInvoicePaidEmailJob::class, function (SendInvoicePaidEmailJob $job): bool {
            return $job->queue === 'emails'
                && $job->afterCommit === true
                && $job->tries === 4
                && $job->timeout === 45
                && $job->data['id'] === 42;
        });
    }

    public function test_paid_invoice_email_is_sent_only_once_for_the_same_invoice(): void
    {
        Schema::create('logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->string('causer_type')->nullable();
            $table->unsignedBigInteger('causer_id')->nullable();
            $table->text('properties')->nullable();
            $table->timestamps();
        });
        Schema::create('activity_log', function (Blueprint $table): void {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('causer_type')->nullable();
            $table->unsignedBigInteger('causer_id')->nullable();
            $table->text('properties')->nullable();
            $table->string('event')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
        });
        Config::set('mail.from.address', null);
        Config::set('mail.mailers.smtp.username', null);
        Config::set('mail.mailers.smtp.password', null);
        Mail::shouldReceive('send')->once()->andReturnNull();

        $job = new SendInvoicePaidEmailJob(['id' => 42, 'email' => 'client@example.test']);
        $job->handle();
        $job->handle();

        $this->assertSame(1, DB::table('logs')->count());
    }

    public function test_notification_uses_after_commit_queue_policy_and_suppresses_duplicate_business_event(): void
    {
        Notification::fake();
        $user = new User();
        $user->id = 7;
        $user->name = 'Task Assignee';
        $task = new Task();
        $task->id = 11;

        $extra = ['_deduplication_key' => 'task:11:assignee:7'];
        $task->notifyUser($user, 'Assigned a new task', 'Task assignment', null, 'added_to_task', $extra);
        $task->notifyUser($user, 'Assigned a new task', 'Task assignment', null, 'added_to_task', $extra);

        Notification::assertSentTo($user, SystemNotification::class, 1);
        Notification::assertSentTo($user, SystemNotification::class, function (SystemNotification $notification): bool {
            return $notification->queue === 'notifications'
                && $notification->afterCommit === true
                && $notification->tries === 4
                && $notification->timeout === 45;
        });
    }

    public function test_failed_email_job_is_recorded_and_can_be_retried_successfully(): void
    {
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
        Config::set('queue.default', 'database');
        Config::set('queue.failed.database', 'sqlite');
        Config::set('queue.connections.database.after_commit', false);
        Mail::shouldReceive('send')->times(4)->andThrow(new RuntimeException('Simulated transport failure'));
        Mail::shouldReceive('send')->once()->andReturnNull();

        SendEmailJob::dispatch('client@example.test', 'Retry test', 'emails.test');
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            Artisan::call('queue:work', ['--once' => true, '--tries' => 4, '--queue' => 'emails']);
            $this->travel(61)->seconds();
        }

        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertSame(0, DB::table('jobs')->count());
        $failedId = DB::table('failed_jobs')->value('uuid');

        Artisan::call('queue:retry', ['id' => [$failedId]]);
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());

        Artisan::call('queue:work', ['--once' => true, '--tries' => 1, '--queue' => 'emails']);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());
    }

    public function test_generic_email_and_push_jobs_have_bounded_retry_policies(): void
    {
        $email = new SendEmailJob('client@example.test', 'Subject', 'emails.test');
        $push = new SendOneSignalJob('7', 'Title', 'Message');

        $this->assertSame('emails', $email->queue);
        $this->assertTrue($email->afterCommit);
        $this->assertSame(4, $email->tries);
        $this->assertSame(45, $email->timeout);
        $this->assertSame('notifications', $push->queue);
        $this->assertTrue($push->afterCommit);
        $this->assertSame(3, $push->tries);
        $this->assertSame(30, $push->timeout);
    }
}
