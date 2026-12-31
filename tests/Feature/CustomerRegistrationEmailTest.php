<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\Payment\NmiController;
use App\Mail\CustomerCredentialEmail;
use App\Mail\CustomerWelcomeEmail;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Role;
use App\Models\Status;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Mockery;
use ReflectionMethod;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomerRegistrationEmailTest extends TestCase
{
    private const EMAIL = 'new.client@example.test';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('queue.default', 'sync');
        Config::set('mail.default', 'array');
        Config::set('app.company', 'Revive Business');
        Config::set('system.client_login_portal_base_url', 'https://portal.example.test');

        DB::purge('sqlite');
        $this->createSchema();

        Status::query()->create(['model' => 'Customer', 'name' => 'active']);
        Role::query()->create(['name' => 'Customer', 'guard_name' => 'customer']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_new_customer_queues_both_emails_to_the_real_email(): void
    {
        Mail::fake();

        $customer = $this->register($this->newLead());
        $customer->refresh();

        $this->assertSame(self::EMAIL, $customer->email);
        $this->assertSame(1, $customer->is_subscribed);
        Mail::assertQueued(CustomerWelcomeEmail::class, 1);
        Mail::assertQueued(CustomerCredentialEmail::class, 1);
        Mail::assertQueued(CustomerWelcomeEmail::class, fn (CustomerWelcomeEmail $mail) => $mail->hasTo(self::EMAIL));
        Mail::assertQueued(CustomerCredentialEmail::class, fn (CustomerCredentialEmail $mail) => $mail->hasTo(self::EMAIL));
    }

    public function test_registration_retry_does_not_duplicate_customer_or_emails(): void
    {
        Mail::fake();
        $lead = $this->newLead();

        $first = $this->register($lead);
        $second = $this->register($lead);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Customer::query()->count());
        Mail::assertQueued(CustomerWelcomeEmail::class, 1);
        Mail::assertQueued(CustomerCredentialEmail::class, 1);
    }

    public function test_existing_customer_does_not_receive_registration_emails_again(): void
    {
        Mail::fake();
        $lead = $this->newLead();
        $existing = $this->register($lead);
        Mail::fake();

        $resolved = $this->register($lead);

        $this->assertTrue($existing->is($resolved));
        Mail::assertNothingQueued();
    }

    public function test_welcome_queue_failure_does_not_prevent_portal_access_email(): void
    {
        $welcome = Mockery::mock();
        $welcome->shouldReceive('queue')->once()->andThrow(new RuntimeException('Simulated welcome queue failure'));
        $credentials = Mockery::mock();
        $credentials->shouldReceive('queue')->once()->withArgs(fn ($mail) => $mail instanceof CustomerCredentialEmail);
        Mail::shouldReceive('to')->twice()->with(self::EMAIL)->andReturn($welcome, $credentials);

        $customer = $this->register($this->newLead());

        $this->assertSame(self::EMAIL, $customer->email);
    }

    public function test_portal_access_queue_failure_does_not_repeat_welcome_email(): void
    {
        $welcome = Mockery::mock();
        $welcome->shouldReceive('queue')->once()->withArgs(fn ($mail) => $mail instanceof CustomerWelcomeEmail);
        $credentials = Mockery::mock();
        $credentials->shouldReceive('queue')->once()->andThrow(new RuntimeException('Simulated credentials queue failure'));
        Mail::shouldReceive('to')->twice()->with(self::EMAIL)->andReturn($welcome, $credentials);

        $this->register($this->newLead());
    }

    public function test_database_queue_processes_both_registration_emails(): void
    {
        Config::set('queue.default', 'database');
        Config::set('queue.connections.database.after_commit', false);

        $sent = [];
        Event::listen(MessageSent::class, function (MessageSent $event) use (&$sent): void {
            $sent[] = [
                'subject' => $event->message->getSubject(),
                'to' => array_map(fn ($address) => $address->getAddress(), $event->message->getTo()),
            ];
        });

        $this->register($this->newLead());

        $this->assertSame(2, DB::table('jobs')->count());
        $this->assertSame([], $sent);

        $this->assertSame(0, Artisan::call('queue:work', ['--once' => true, '--tries' => 1, '--queue' => 'emails,notifications,default']));
        $this->assertSame(0, Artisan::call('queue:work', ['--once' => true, '--tries' => 1, '--queue' => 'emails,notifications,default']));

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->assertCount(2, $sent);
        $this->assertSame(['Welcome to Revive Business!', 'Your Customer Portal Access'], array_column($sent, 'subject'));
        $this->assertSame([[self::EMAIL], [self::EMAIL]], array_column($sent, 'to'));
    }

    private function newLead(): Lead
    {
        return Lead::query()->create([
            'name' => 'New Client',
            'email' => self::EMAIL,
            'phone' => '+1 555 0100',
        ]);
    }

    private function register(Lead $lead): Customer
    {
        $method = new ReflectionMethod(NmiController::class, 'storeCustomer');

        return $method->invoke(app(NmiController::class), $lead);
    }

    private function createSchema(): void
    {
        Schema::create('statuses', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('model');
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->unsignedBigInteger('status_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('username')->nullable();
            $table->string('name');
            $table->string('email');
            $table->boolean('is_subscribed')->default(true);
            $table->string('unsubscribe_token')->nullable();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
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
    }
}
