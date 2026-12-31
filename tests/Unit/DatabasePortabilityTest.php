<?php

namespace Tests\Unit;

use App\Enum\OrderStatusEnum;
use App\Enum\PaymentStatusEnum;
use App\Enum\TransactionTypeEnum;
use App\Http\Controllers\Api\Backoffice\DashboardController;
use App\Http\Controllers\Api\Backoffice\ReportController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class DatabasePortabilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');
    }

    public function test_dashboard_sales_use_portable_month_and_non_negative_balance_queries(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lead_id');
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->decimal('amount', 12, 2);
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->decimal('amount', 12, 2);
            $table->string('status');
            $table->string('type')->nullable();
            $table->timestamp('transaction_time')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        foreach ([1, 2] as $id) {
            DB::table('orders')->insert([
                'id' => $id,
                'lead_id' => $id,
                'status' => OrderStatusEnum::PARTIAL->value,
                'created_at' => '2026-12-15 10:00:00',
                'updated_at' => '2026-12-15 10:00:00',
            ]);
        }
        DB::table('invoices')->insert([
            ['id' => 1, 'order_id' => 1, 'amount' => 100, 'status' => 'sent', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'order_id' => 2, 'amount' => 50, 'status' => 'sent', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('payments')->insert([
            ['invoice_id' => 1, 'amount' => 30, 'status' => PaymentStatusEnum::PAID->value, 'type' => TransactionTypeEnum::CREDIT->value, 'transaction_time' => '2026-12-16 10:00:00', 'created_at' => now(), 'updated_at' => now()],
            ['invoice_id' => 2, 'amount' => 70, 'status' => PaymentStatusEnum::PAID->value, 'type' => TransactionTypeEnum::CREDIT->value, 'transaction_time' => '2026-12-16 10:00:00', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $controller = (new ReflectionClass(DashboardController::class))->newInstanceWithoutConstructor();
        $sales = (new ReflectionMethod($controller, 'orderSales'))->invoke(
            $controller,
            '2026-12-01 00:00:00',
            '2026-12-31 23:59:59'
        );
        $monthly = (new ReflectionMethod($controller, 'monthlySales'))->invoke(
            $controller,
            '2026-12-01 00:00:00',
            '2026-12-31 23:59:59'
        );

        $this->assertSame(150.0, $sales['invoiced_amount']);
        $this->assertSame(70.0, $sales['outstanding_amount'], 'Overpayment must not create a negative outstanding balance.');
        $this->assertSame(100.0, $sales['revenue']);
        $this->assertSame('2026-12', $monthly->first()['month_key']);
        $this->assertSame(2, $monthly->first()['orders']);
        $this->assertSame(100.0, $monthly->first()['revenue']);
    }

    public function test_call_report_preserves_month_and_duration_fields_on_sqlite(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('agent_call_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('no_of_dials')->default(0);
            $table->integer('answered_calls')->default(0);
            $table->integer('interested_leads')->default(0);
            $table->time('call_duration')->nullable();
            $table->date('report_date');
        });
        Schema::create('team_user', function (Blueprint $table) {
            $table->unsignedBigInteger('team_id');
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('author_id')->nullable();
        });
        Schema::create('entity_relationships', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('user_id');
            $table->string('model_type');
        });
        Schema::create('log_entity_statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('status_id');
            $table->string('model_type');
        });
        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        DB::table('users')->insert(['id' => 1, 'name' => 'Agent']);
        DB::table('agent_call_reports')->insert([
            ['user_id' => 1, 'no_of_dials' => 10, 'answered_calls' => 4, 'interested_leads' => 2, 'call_duration' => '01:00:00', 'report_date' => '2026-12-10'],
            ['user_id' => 1, 'no_of_dials' => 5, 'answered_calls' => 1, 'interested_leads' => 1, 'call_duration' => '00:30:30', 'report_date' => '2026-12-11'],
        ]);
        DB::table('users')->insert(['id' => 2, 'name' => 'Another assignee']);
        DB::table('leads')->insert(['id' => 1, 'author_id' => 1]);
        DB::table('entity_relationships')->insert([
            ['model_id' => 1, 'user_id' => 1, 'model_type' => 'Lead'],
            ['model_id' => 1, 'user_id' => 2, 'model_type' => 'Lead'],
        ]);
        DB::table('statuses')->insert([
            ['id' => 1, 'name' => 'Approved'],
            ['id' => 2, 'name' => 'Sale Generated'],
        ]);
        DB::table('log_entity_statuses')->insert([
            ['model_id' => 1, 'status_id' => 1, 'model_type' => 'Lead'],
            ['model_id' => 1, 'status_id' => 2, 'model_type' => 'Lead'],
        ]);

        $report = (new ReflectionMethod(new ReportController(), 'callsCounterReport'))->invoke(
            new ReportController(),
            new Request(['date_from' => '2026-12-01', 'date_to' => '2026-12-31'])
        )->first();

        $this->assertSame('2026-12', $report->month_key);
        $this->assertSame('Dec 2026', $report->report_month);
        $this->assertSame('01:30:30', $report->call_duration);
        $this->assertSame(15, (int) $report->no_of_dials);
        $this->assertSame(5, (int) $report->answered_calls);
        $this->assertSame(3, (int) $report->interested_leads);
        $this->assertSame(1, (int) $report->leads_gen);
        $this->assertSame(1, (int) $report->assigned_leads);
        $this->assertSame(1, (int) $report->approved_leads);
        $this->assertSame(1, (int) $report->sales_generated);
        $this->assertSame(20.0, $report->qualified_lead);
        $this->assertSame(100.0, $report->closing_lead);
        $this->assertObjectNotHasProperty('call_duration_seconds', $report);
    }
}
