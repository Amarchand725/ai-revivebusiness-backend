<?php

namespace App\Services;

use App\Enum\InvoiceStatusEnum;
use App\Enum\OrderStatusEnum;
use App\Enum\PaymentStatusEnum;
use App\Enum\SubscriptionStatusEnum;
use App\Enum\TransactionTypeEnum;
use App\Helpers\DecryptHelper;
use App\Models\Card;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\PaymentType;
use App\Models\Subscription;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Abstract base for payment gateway services. Holds the shared account/credential
 * state, the gateway contract every subclass must fulfil, and the gateway-agnostic
 * post-payment completion logic (mark paid, recompute order status, activate
 * recurring subscriptions, and process recurring webhook charges). payment_accounts.data
 * holds env-variable NAMES ([0]=secret, [1]=public, [2]=processor_id); the real
 * keys are the decrypted values of those env entries.
 */
abstract class PaymentGatewayService
{
    protected PaymentAccount $account;

    protected string $secretApiKey = '';

    protected string $publicApiKey = '';

    public function __construct(PaymentAccount $account)
    {
        $this->account = $account;
        $this->initializeFromAccount($account);
    }

    /**
     * Public key for client-side tokenization (Collect.js and similar).
     */
    public function getPublicApiKey(): string
    {
        return $this->publicApiKey;
    }

    /**
     * Resolve credentials from the payment account's data array. The stored
     * values are env-variable NAMES; the real keys are the decrypted values of
     * those env entries.
     */
    protected function initializeFromAccount(PaymentAccount $account): void
    {
        $data = $account->data ?? [];

        $this->secretApiKey = $this->resolveCredential($data[0] ?? null);
        $this->publicApiKey = $this->resolveCredential($data[1] ?? null);
    }

    /**
     * Guard for outbound gateway calls. Settling a charge that already happened
     * (webhook completion) needs no credentials, so the check lives here instead
     * of the constructor — otherwise a missing key would break bookkeeping too.
     */
    protected function requireSecretKey(): void
    {
        if (! empty($this->secretApiKey)) {
            return;
        }

        $envName = ($this->account->data[0] ?? null) ?: '(not set)';

        throw new Exception(
            "Payment credentials not found for account '{$this->account->name}'. "
            ."The env variable '{$envName}' is empty — set it in .env, and if config is "
            ."cached run `php artisan config:clear`."
        );
    }

    /**
     * Turn a stored env-variable name into its real credential value. In
     * production the env value is Halite-encrypted; in environments without the
     * encryption key file (or with plain keys), fall back to the raw env value.
     */
    protected function resolveCredential(?string $envName): string
    {
        if (empty($envName)) {
            return '';
        }

        // Prefer Laravel's env(), then the OS environment so credentials still
        // resolve when config is cached (env() alone returns null in that case).
        $value = env($envName)
            ?: ($_ENV[$envName] ?? null)
            ?: ($_SERVER[$envName] ?? null)
            ?: (getenv($envName) ?: null);

        if (empty($value)) {
            return '';
        }

        try {
            return DecryptHelper::decryptdata($value) ?: $value;
        } catch (\Throwable $e) {
            // No key file / not encrypted — treat the env value as a plain key.
            return $value;
        }
    }

    /**
     * Charge an amount now. $token is a client-side card token (empty when raw
     * card details are supplied via $meta['card']). $meta carries billing +
     * card metadata, and $meta['vault_card'] (default true) decides whether the
     * card is stored in the gateway's customer vault — a one-time order is
     * charged and forgotten, so it passes false. Returns a normalized result.
     *
     * @return array{success:bool, transaction_id?:string, customer_vault_id?:string, cc_type?:string, status?:string, response?:array, error?:string}
     */
    abstract public function charge(string $token, float $amount, array $meta = []): array;

    /**
     * Create a recurring subscription against a vaulted card.
     *
     * @param  array{vault_id?:string, amount?:float, billing_cycle?:string, start_date?:string, description?:string, meta?:array}  $params
     * @return array{success:bool, subscription_id?:string, response?:array, error?:string}
     */
    abstract public function createRecurringSubscription(array $params): array;

    /**
     * Map a raw gateway status to an internal PaymentStatusEnum value.
     */
    abstract public function mapStatus(string $gatewayStatus): string;

    /*
    |--------------------------------------------------------------------------
    | Post-payment completion (gateway-agnostic)
    |--------------------------------------------------------------------------
    */

    /**
     * Mark the payment/invoice paid and recompute order status. On the first
     * successful payment against a recurring order, stand up the NMI subscription
     * using the vaulted card.
     */
    public function handlePaymentCompleted(Payment $payment, ?Card $card = null): Payment
    {
        $payment->loadMissing('invoice.order');
        $invoice = $payment->invoice;
        $order = $invoice->order;

        // Capture the order status BEFORE any mutation — it decides whether this
        // is the first customer payment (drives one-time subscription creation).
        $preStatus = $order?->status;

        // 1. Payment -> paid
        $payment->update([
            'status' => PaymentStatusEnum::PAID->value,
            'transaction_time' => $payment->transaction_time ?? now(),
        ]);

        // Keep the payment and invoice allocation linked before reconciliation.
        app(PaymentReconciliationService::class)->allocate(
            $payment,
            $invoice,
            min((float) $payment->amount, (float) $invoice->amount)
        );
        app(PaymentReconciliationService::class)->reconcileInvoice($invoice);
        $invoice->refresh();

        // 3. Order status + customer + subscription activation (order-linked invoices)
        if ($order) {
            $isRecurring = $this->orderHasRecurring($order);

            // First customer payment: create the customer from the lead, then
            // stand up any recurring subscriptions (both run once).
            if ($preStatus === OrderStatusEnum::UNPAID->value) {
                $this->resolveOrderCustomer($order);

                if ($isRecurring) {
                    $this->activateOrderSubscriptions($order, $card);
                }
            }

            $this->updateOrderStatus($order, $isRecurring);

            if ($invoice->status === InvoiceStatusEnum::PAID->value) {
                $invoice->loadMissing(['brand', 'account', 'currency', 'order.lead']);
                $lead = $invoice->order?->lead;

                \App\Helpers\EmailHelper::emailSender([
                    'name' => $lead?->name,
                    'phonenumber' => $lead?->phone,
                    'address' => $lead?->address,
                    'id' => $invoice->id,
                    'description' => $invoice->note,
                    'amount' => $invoice->amount,
                    'brand' => $invoice->brand,
                    'currency' => $invoice->currency?->symbol ?? '$',
                    'payment_account' => $invoice->account,
                    'email' => $lead?->email,
                ]);
            }
        }

        return $payment;
    }

    /**
     * Get the order's customer, creating it from the lead the first time (reused
     * by email across orders). Sets order.customer_id and returns the customer.
     */
    public function resolveOrderCustomer(Order $order): ?Customer
    {
        if ($order->customer_id) {
            return $order->customer()->first();
        }

        $order->loadMissing('lead');
        $lead = $order->lead;

        if (! $lead || empty($lead->email)) {
            return null;
        }

        $customer = Customer::firstOrCreate(
            ['email' => $lead->email],
            [
                'lead_id' => $lead->id,
                'name' => $lead->name ?? '',
                'phone' => $lead->phone,
                // password is NOT NULL; migrated/auto customers get a random one
                // (hashed via the model cast). status_id is set by the model.
                'password' => Str::random(32),
            ]
        );

        $order->update(['customer_id' => $customer->id]);

        return $customer;
    }

    /**
     * A recurring order is serviced by its subscription and never auto-completes,
     * so it stays partial. A direct (non-recurring) order becomes paid once its
     * paid invoices cover the amount, otherwise partial.
     */
    protected function updateOrderStatus(Order $order, bool $isRecurring): void
    {
        if ($isRecurring) {
            $order->update(['status' => OrderStatusEnum::PARTIAL->value]);

            return;
        }

        $order->load('invoices');

        $paid = (float) $order->invoices
            ->where('status', InvoiceStatusEnum::PAID->value)
            ->sum('amount');

        $status = $paid >= (float) $order->amount
            ? OrderStatusEnum::PAID
            : OrderStatusEnum::PARTIAL;

        $order->update(['status' => $status->value]);
    }

    /**
     * An order is recurring when it carries a subscription (created for every
     * recurring service) or a recurring line item.
     *
     * Public because the charge flow reads it too: the card is vaulted on
     * exactly the orders whose subscriptions activateOrderSubscriptions() will
     * later bill. A one-time order has neither, so it is charged as a plain
     * sale and never enters the customer vault. Keeping both decisions on this
     * one signal is what stops a recurring subscription from being activated
     * without a vaulted card to bill.
     */
    public function orderHasRecurring(Order $order): bool
    {
        return $order->subscriptions()->exists()
            || $order->orderServices()->where('is_recurring', true)->exists();
    }

    /**
     * On the first successful payment, activate every pending recurring
     * subscription. The first period is covered by the sale, so the recurring
     * plan starts on the next cycle. Runs once — subsequent payments find no
     * pending subscriptions.
     */
    protected function activateOrderSubscriptions(Order $order, ?Card $card): void
    {
        // Recurring billing needs a vaulted card (cheque/manual payments skip this).
        if (! $card || ! $card->token) {
            return;
        }

        $pending = $order->subscriptions()
            ->where('status', SubscriptionStatusEnum::PENDING->value)
            ->get();

        if ($pending->isEmpty()) {
            return;
        }

        foreach ($pending as $subscription) {
            $nextBilling = $this->nextBillingDate($subscription->billing_cycle);

            $result = $this->createRecurringSubscription([
                'vault_id' => $card->token,
                'amount' => (float) $subscription->price,
                'billing_cycle' => $subscription->billing_cycle,
                'start_date' => $nextBilling->toDateString(),
                'description' => "Order {$order->uuid} - subscription {$subscription->uuid}",
                'meta' => [
                    'subscription_uuid' => $subscription->uuid,
                    'order_uuid' => $order->uuid,
                    'subscription_id' => $subscription->id,
                ],
            ]);

            if (! $result['success']) {
                // Don't fail the payment; leave this subscription pending to retry.
                Log::warning('Recurring subscription activation failed', [
                    'subscription_id' => $subscription->id,
                    'error' => $result['error'] ?? 'unknown',
                ]);
                continue;
            }

            $subscription->update([
                'status' => SubscriptionStatusEnum::ACTIVE->value,
                'card_id' => $card->id,
                'payment_account_id' => $card->payment_account_id,
                'gateway_id' => $result['subscription_id'],
                // start_date = creation date; end_date = next billing + 2-day grace.
                'start_date' => now()->toDateString(),
                'next_billing_date' => $nextBilling->toDateString(),
                'end_date' => $nextBilling->copy()->addDays(2)->toDateString(),
                'gateway_response' => $result['response'] ?? null,
            ]);
        }
    }

    protected function nextBillingDate(string $billingCycle, ?Carbon $from = null): Carbon
    {
        $base = $from ? $from->copy() : Carbon::now();

        return match (strtolower($billingCycle)) {
            'daily' => $base->addDay(),
            'weekly' => $base->addWeek(),
            'monthly' => $base->addMonth(),
            'quarterly' => $base->addMonths(3),
            'bi-quarterly' => $base->addMonths(6),
            default => $base->addYear(),
        };
    }

    /**
     * Handle a recurring subscription charge received via the gateway webhook.
     * Creates a fresh paid invoice + payment against the subscription's order and
     * advances the subscription's billing date. Idempotent by transaction id.
     *
     * @param  array{transaction_id?:string, amount?:float|string, cc_type?:string, response?:array}  $charge
     */
    public function handleRecurringCharge(Subscription $subscription, array $charge): ?Payment
    {
        $transactionId = $charge['transaction_id'] ?? null;

        // Idempotency: ignore a webhook we've already recorded.
        if ($transactionId && Payment::where('transaction_id', $transactionId)->lockForUpdate()->first()) {
            return null;
        }

        $subscription->loadMissing('order');
        $order = $subscription->order;
        if (! $order) {
            return null;
        }

        $amount = isset($charge['amount']) ? (float) $charge['amount'] : (float) $subscription->price;
        $cardTypeId = PaymentType::where('name', 'card')->value('id');
        $accountId = $subscription->payment_account_id ?? $order->account_id;
        $gatewayId = PaymentAccount::whereKey($accountId)->value('payment_gateway_id');

        // New paid invoice for this billing period (shared builder on the order).
        $invoice = $order->createInvoiceRecord([
            'account_id' => $accountId,
            'payment_type_id' => $cardTypeId,
            'note' => "Recurring charge - subscription {$subscription->uuid}",
            'amount' => $amount,
            'usd_amount' => $amount,
            'status' => InvoiceStatusEnum::PAID->value,
        ]);

        $payment = $invoice->payments()->create([
            'payment_account_id' => $invoice->account_id,
            'payment_type_id' => $cardTypeId,
            'gateway_id' => $gatewayId,
            'transaction_id' => $transactionId,
            'transaction_time' => now(),
            'amount' => $amount,
            'usd_amount' => $amount,
            // Money direction, not the charge kind — see TransactionTypeEnum.
            // 'recurring' is not a valid enum value and was stored as ''.
            'type' => TransactionTypeEnum::CREDIT->value,
            'cc_type' => $charge['cc_type'] ?? null,
            'status' => PaymentStatusEnum::PAID->value,
            'response' => $charge['response'] ?? null,
        ]);

        app(PaymentReconciliationService::class)->allocate($payment, $invoice, $amount);
        app(PaymentReconciliationService::class)->reconcileInvoice($invoice);

        // Advance the billing schedule from the current next_billing_date;
        // end_date trails it by the 2-day grace period.
        $from = $subscription->next_billing_date
            ? Carbon::parse($subscription->next_billing_date)
            : Carbon::now();
        $next = $this->nextBillingDate($subscription->billing_cycle, $from);

        $subscription->update([
            'next_billing_date' => $next->toDateString(),
            'end_date' => $next->copy()->addDays(2)->toDateString(),
        ]);

        // Keep the order in step with its invoices, same rule as an inline
        // payment: a recurring order stays partial, a settled one goes paid.
        $this->updateOrderStatus($order, $this->orderHasRecurring($order));

        return $payment;
    }
}
