<?php

namespace Tests\Feature;

use App\Enum\InvoiceStatusEnum;
use App\Http\Controllers\Api\Payment\PaymentGatewayController;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\PaymentType;
use App\Models\Subscription;
use App\Services\PaymentGatewayService;
use App\Services\PaymentReconciliationService;
use Exception;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentWorkflowTest extends TestCase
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

    public function test_partial_and_multiple_payments_reconcile_remaining_balance_and_status(): void
    {
        $invoice = $this->invoice();
        $reconciliation = app(PaymentReconciliationService::class);

        foreach ([40, 60] as $amount) {
            $payment = $invoice->payments()->create([
                'amount' => $amount,
                'usd_amount' => $amount,
                'status' => 'paid',
                'type' => 'credit',
            ]);
            $reconciliation->allocate($payment, $invoice, $amount);
            $reconciliation->reconcileInvoice($invoice);
            if ($amount === 40) {
                $this->assertSame(60.0, (float) $invoice->fresh()->remaining_amount);
                $this->assertSame(InvoiceStatusEnum::PARTIAL->value, $invoice->fresh()->status);
            }
        }

        $invoice->refresh();
        $this->assertSame(100.0, (float) $invoice->paid_amount);
        $this->assertSame(0.0, (float) $invoice->remaining_amount);
        $this->assertSame(InvoiceStatusEnum::PAID->value, $invoice->status);
        $this->assertSame('paid', $invoice->order->status);
        $this->assertSame(2, $invoice->payments()->count());
        $this->assertSame(2, $invoice->allocations()->count());
    }

    public function test_duplicate_webhook_does_not_duplicate_financial_updates(): void
    {
        $invoice = $this->invoice();
        \Illuminate\Support\Facades\Bus::fake();
        $invoice->order->setRelation('lead', new \App\Models\Lead([
            'name' => 'Test Client',
            'email' => 'client@example.test',
        ]));
        $controller = new PaymentWorkflowTestController;
        $payload = [
            'transactionid' => 'gateway-transaction-1',
            'cc_type' => 'visa',
        ];

        $first = $controller->settle($invoice, $payload, $payload);
        $second = $controller->settle($invoice, $payload, $payload);

        $this->assertSame('paid', $first['invoice_status']);
        $this->assertSame('paid', $second['invoice_status']);
        $this->assertSame(1, Payment::query()->where('transaction_id', 'gateway-transaction-1')->count());
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame(1, $invoice->allocations()->count());
        $this->assertSame(100.0, (float) $invoice->fresh()->paid_amount);
        $this->assertSame(0.0, (float) $invoice->fresh()->remaining_amount);
        \Illuminate\Support\Facades\Bus::assertDispatched(\App\Jobs\SendInvoicePaidEmailJob::class, 2);
    }

    public function test_payment_stores_submitted_card_type_when_gateway_omits_it(): void
    {
        $payment = (new PaymentWorkflowTestController)->savePayment(
            $this->invoice(),
            ['transaction_id' => 'transaction-without-card-type', 'status' => 'paid'],
            ['card_meta' => ['cc_type' => 'visa']],
        );

        $this->assertSame('visa', $payment->cc_type);
    }

    public function test_already_paid_invoice_is_rejected_before_gateway_processing(): void
    {
        $invoice = $this->invoice();
        $invoice->update(['status' => InvoiceStatusEnum::PAID->value]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('This invoice has already been paid.');

        (new PaymentWorkflowTestController)->charge($invoice);
    }

    private function invoice(): Invoice
    {
        $account = PaymentAccount::query()->create(['name' => 'Test account']);
        $order = Order::query()->create(['amount' => 100, 'status' => 'partial']);

        return $order->invoices()->create([
            'account_id' => $account->id,
            'payment_type_id' => PaymentType::query()->create(['name' => 'card'])->id,
            'amount' => 100,
            'usd_amount' => 100,
            'status' => InvoiceStatusEnum::UNPAID->value,
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('payment_accounts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->unsignedBigInteger('payment_gateway_id')->nullable();
            $table->string('name')->nullable();
            $table->text('data')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('payment_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('order_number')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->softDeletes();
        });
        Schema::create('order_services', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->softDeletes();
            $table->boolean('is_recurring')->default(false);
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('payment_type_id')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('usd_amount', 12, 2)->default(0);
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedBigInteger('payment_account_id')->nullable();
            $table->unsignedBigInteger('payment_type_id')->nullable();
            $table->unsignedBigInteger('gateway_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->timestamp('transaction_time')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('usd_amount', 12, 2)->default(0);
            $table->string('type')->nullable();
            $table->string('cc_type')->nullable();
            $table->string('client_ip')->nullable();
            $table->string('status')->nullable();
            $table->text('response')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->unsignedBigInteger('payment_id');
            $table->unsignedBigInteger('invoice_id');
            $table->decimal('amount_applied', 12, 2)->default(0);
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

class PaymentWorkflowTestController extends PaymentGatewayController
{
    protected function getPaymentService(PaymentAccount $account): PaymentGatewayService
    {
        return new class($account) extends PaymentGatewayService
        {
            public function charge(string $token, float $amount, array $meta = []): array
            {
                throw new Exception('The gateway must not be called for an already-paid invoice.');
            }

            public function createRecurringSubscription(array $params): array
            {
                return ['success' => false];
            }

            public function mapStatus(string $gatewayStatus): string
            {
                return $gatewayStatus;
            }
        };
    }

    protected function resolveWebhookSubscription(array $payload): ?Subscription
    {
        return null;
    }

    public function settle(Invoice $invoice, array $body, array $data): array
    {
        return $this->settleInvoiceFromWebhook($invoice, $body, $data);
    }

    public function charge(Invoice $invoice): Invoice
    {
        return $this->processCharge($invoice, 'unused-token', 100, []);
    }

    public function savePayment(Invoice $invoice, array $result, array $meta): Payment
    {
        return $this->storePayment($invoice, $result, $meta);
    }
}
