<?php

namespace Tests\Feature;

use App\DTOs\RequestParams;
use App\Http\Controllers\Api\Backoffice\InvoiceController;
use App\Http\Controllers\DeveloperController;
use App\Http\Requests\InvoiceRequest;
use App\Models\Invoice;
use App\Repositories\Contracts\InvoiceRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Eloquents\InvoiceRepository;
use App\Repositories\Eloquents\PaymentRepository;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class CustomInvoiceIdTest extends TestCase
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

    public function test_controller_store_assigns_a_server_generated_six_digit_id(): void
    {
        $repository = Mockery::mock(InvoiceRepositoryContract::class);
        $repository->shouldReceive('storeModel')->once()->andReturnUsing(function (array $payload): Invoice {
            $this->assertMatchesRegularExpression('/^\d{6}$/', $payload['custom_invoice_id']);
            $this->assertGreaterThanOrEqual(100000, (int) $payload['custom_invoice_id']);
            $this->assertLessThanOrEqual(999999, (int) $payload['custom_invoice_id']);

            return Invoice::query()->create($payload);
        });
        $request = Mockery::mock(InvoiceRequest::class);
        $request->shouldReceive('validated')->once()->andReturn(['order_id' => 1, 'amount' => 100]);
        $controller = new InvoiceController($repository, Mockery::mock(OrderRepositoryContract::class));

        $response = $controller->store($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseCount('invoices', 1);
        $this->assertNotNull(Invoice::query()->first()->custom_invoice_id);
    }

    public function test_database_rejects_duplicate_custom_invoice_ids(): void
    {
        Invoice::query()->create(['custom_invoice_id' => '123456', 'amount' => 100]);

        $this->expectException(QueryException::class);
        Invoice::query()->create(['custom_invoice_id' => '123456', 'amount' => 100]);
    }

    public function test_backfill_is_chunked_idempotent_and_preserves_assigned_ids(): void
    {
        $originalTime = '2020-01-01 00:00:00';
        DB::table('invoices')->insert([
            ['uuid' => 'assigned', 'custom_invoice_id' => '123456', 'amount' => 100, 'created_at' => $originalTime, 'updated_at' => $originalTime],
            ['uuid' => 'missing-1', 'custom_invoice_id' => null, 'amount' => 100, 'created_at' => $originalTime, 'updated_at' => $originalTime],
            ['uuid' => 'missing-2', 'custom_invoice_id' => '', 'amount' => 100, 'created_at' => $originalTime, 'updated_at' => $originalTime],
        ]);
        $controller = new DeveloperController();

        $first = $controller->custom_invoice_generate()->getData(true);
        $second = $controller->custom_invoice_generate()->getData(true);

        $this->assertSame(2, $first['updated_invoices']);
        $this->assertSame(0, $second['updated_invoices']);
        $ids = Invoice::query()->pluck('custom_invoice_id');
        $this->assertCount(3, $ids->unique());
        $this->assertSame('123456', Invoice::query()->where('uuid', 'assigned')->value('custom_invoice_id'));
        foreach ($ids as $id) {
            $this->assertMatchesRegularExpression('/^\d{6}$/', $id);
        }

        $route = Route::getRoutes()->getByName('custom_invoice_generate');
        $this->assertNotNull($route);
        $this->assertContains('auth:sanctum', $route->middleware());
        $this->assertContains('role:Admin', $route->middleware());
    }

    public function test_invoice_and_payment_search_callbacks_support_full_partial_and_cleared_invoice_id_searches(): void
    {
        foreach (['123456', '999123', '654321'] as $index => $customId) {
            Invoice::query()->create([
                'uuid' => 'invoice-'.$index,
                'custom_invoice_id' => $customId,
                'amount' => 100,
            ]);
        }
        foreach ([1, 3] as $invoiceId) {
            DB::table('payments')->insert([
                'uuid' => 'payment-'.$invoiceId,
                'invoice_id' => $invoiceId,
                'amount' => 100,
                'status' => 'paid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $invoices = new InvoiceRepository(new Invoice());
        $payments = new PaymentRepository(new \App\Models\Payment());

        $this->assertSame(['123456'], $this->invoiceIds($invoices->getAll(new RequestParams(search: '123456'))));
        $this->assertSame(['999123', '123456'], $this->invoiceIds($invoices->getAll(new RequestParams(search: '123'))));
        $this->assertCount(3, $this->invoiceIds($invoices->getAll(new RequestParams())));
        $this->assertSame(['payment-1'], $this->paymentIds($payments->getAll(new RequestParams(search: '123456'))));
        $this->assertSame(['payment-1'], $this->paymentIds($payments->getAll(new RequestParams(search: '123'))));
        $this->assertCount(2, $this->paymentIds($payments->getAll(new RequestParams())));
    }

    private function invoiceIds($result): array
    {
        return collect($result->resource->items())->pluck('custom_invoice_id')->values()->all();
    }

    private function paymentIds($result): array
    {
        return collect($result->resource->items())->pluck('uuid')->values()->all();
    }

    private function createSchema(): void
    {
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('custom_invoice_id', 6)->nullable()->unique();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('usd_amount', 12, 2)->default(0);
            $table->text('note')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('payment_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('payment_gateways', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedBigInteger('payment_type_id')->nullable();
            $table->unsignedBigInteger('gateway_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->timestamp('transaction_time')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status')->nullable();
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
    }
}
