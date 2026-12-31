<?php

namespace Tests\Feature;

use App\Enum\BillingCycleEnum;
use App\Enum\SubscriptionStatusEnum;
use App\Http\Requests\AttachmentRequest;
use App\Http\Requests\TaskCommentRequest;
use App\Http\Resources\TaskResource;
use App\Models\Attachment;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use App\Repositories\Eloquents\OrderRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemainingRequirementsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        DB::purge('sqlite');
        $this->createSchema();
    }

    public function test_recurring_capable_service_can_be_purchased_once_with_correct_totals(): void
    {
        $service = Service::query()->create(['name' => 'SEO', 'is_recurring' => true]);

        $order = app(OrderRepository::class)->storeModel([
            'services' => [[
                'id' => $service->id,
                'price' => 250,
                'billing_cycle' => BillingCycleEnum::ONETIME->value,
            ]],
        ], false);

        $this->assertSame(250.0, (float) $order->amount);
        $this->assertSame(250.0, (float) $order->invoices()->sum('amount'));
        $this->assertFalse((bool) $order->orderServices()->first()->is_recurring);
        $this->assertSame(0, $order->subscriptions()->count());
    }

    public function test_recurring_billing_still_creates_pending_subscription(): void
    {
        $service = Service::query()->create(['name' => 'SEO', 'is_recurring' => true]);

        $order = app(OrderRepository::class)->storeModel([
            'services' => [[
                'id' => $service->id,
                'price' => 250,
                'billing_cycle' => BillingCycleEnum::MONTHLY->value,
            ]],
        ], false);

        $subscription = $order->subscriptions()->sole();
        $this->assertTrue((bool) $order->orderServices()->first()->is_recurring);
        $this->assertSame(BillingCycleEnum::MONTHLY->value, $subscription->billing_cycle);
        $this->assertSame(SubscriptionStatusEnum::PENDING->value, $subscription->status);
        $this->assertSame(250.0, (float) $order->invoices()->sum('amount'));
    }

    public function test_task_response_contains_parent_task_and_lead_attachments(): void
    {
        Storage::fake('s3');
        $lead = Lead::query()->create(['name' => 'Acme', 'email' => 'client@example.test']);
        $lead->attachments()->create([
            'uuid' => '1e32726d-9be0-4b0f-a24a-b53c48a2dd78',
            'title' => 'brief.pdf',
            'type' => 'application/pdf',
            'path' => 'uploads/leads/brief.pdf',
            'disk' => 's3',
        ]);
        $parent = Task::query()->create(['title' => 'Parent task']);
        $task = Task::query()->create(['title' => 'Child task', 'parent_id' => $parent->id, 'lead_id' => $lead->id]);
        $task->load(['parent', 'lead.attachments']);

        $data = TaskResource::make($task)->toArray(Request::create('/'));

        $this->assertSame('Parent task', $data['parent']['title']);
        $this->assertSame('Acme', $data['lead']['name']);
        $this->assertSame('brief.pdf', $data['lead']['attachments'][0]['title']);
    }

    public function test_only_assignees_can_upload_and_link_task_attachments(): void
    {
        $assigned = $this->user('Assigned');
        $unassigned = $this->user('Unassigned');
        $task = Task::query()->create(['title' => 'Assigned work']);
        $task->assignees()->attach($assigned->id, ['role' => 'assignee']);

        Auth::login($assigned);
        $this->assertTrue($this->taskCommentRequest($task, ['attachment-uuid'])->authorize());
        $this->assertTrue($this->attachmentRequest($task)->authorize());

        Auth::login($unassigned);
        $this->assertFalse($this->taskCommentRequest($task, ['attachment-uuid'])->authorize());
        $this->assertFalse($this->attachmentRequest($task)->authorize());
        $this->assertTrue($this->taskCommentRequest($task)->authorize());
    }

    private function taskCommentRequest(Task $task, array $attachments = []): TaskCommentRequest
    {
        $request = TaskCommentRequest::create('/', 'POST', [
            'task_id' => $task->uuid,
            'attachments' => $attachments,
        ]);
        $request->setUserResolver(fn () => Auth::user());

        return $request;
    }

    private function attachmentRequest(Task $task): AttachmentRequest
    {
        $request = AttachmentRequest::create('/', 'POST', [
            'model_type' => 'Task',
            'model_id' => $task->uuid,
        ]);
        $request->setUserResolver(fn () => Auth::user());

        return $request;
    }

    private function user(string $name): User
    {
        $id = DB::table('users')->insertGetId(['name' => $name, 'email' => strtolower($name).'@example.test']);

        return User::query()->findOrFail($id);
    }

    private function createSchema(): void
    {
        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable();
            $table->id();
            $table->string('order_number')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status')->nullable();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('payment_type_id')->nullable();
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('order_services', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable();
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('service_id');
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_recurring')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable();
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('payment_account_id')->nullable();
            $table->string('billing_cycle')->nullable();
            $table->string('status')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable();
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('payment_type_id')->nullable();
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->text('note')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('usd_amount', 12, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('payment_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->softDeletes();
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
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('dba_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('reference_code')->nullable();
            $table->string('title')->nullable();
            $table->string('priority')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('deadline')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('task_users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role');
            $table->timestamps();
        });
        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('author_type')->nullable();
            $table->unsignedBigInteger('author_id')->nullable();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('title')->nullable();
            $table->string('type')->nullable();
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->string('cloud_path')->nullable();
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->string('orientation')->nullable();
            $table->text('comment')->nullable();
            $table->integer('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
