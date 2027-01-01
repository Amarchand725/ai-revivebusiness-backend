<?php

namespace App\Http\Controllers\Api\Payment;

use App\Enum\PaymentStatusEnum;
use App\Enum\TransactionTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\PaymentType;
use App\Models\Subscription;
use App\Services\PaymentGatewayService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * Abstract base that orchestrates the charge + webhook flow so each gateway
 * subclass stays thin: it only resolves its own service and identifies the
 * subscription behind a webhook.
 */
abstract class PaymentGatewayController extends Controller
{
    /**
     * Build the concrete gateway service for the given account.
     */
    abstract protected function getPaymentService(PaymentAccount $account): PaymentGatewayService;

    /**
     * Identify the local subscription referenced by a webhook payload.
     */
    abstract protected function resolveWebhookSubscription(array $payload): ?Subscription;

    /**
     * Charge template: run the sale, vault the card, record the payment and
     * hand off to the gateway service's completion logic — all inside one
     * transaction.
     */
    protected function processCharge(Invoice $invoice, string $token, float $amount, array $meta): Invoice
    {
        $account = $invoice->account;
        if (! $account) {
            throw new Exception('No payment account is configured for this invoice.');
        }

        // Sent to the gateway and echoed back on webhooks for this sale.
        $meta['invoice_uuid'] = $invoice->uuid;
        $meta['order_uuid'] = $invoice->order?->uuid;

        return DB::transaction(function () use ($invoice, $account, $token, $amount, $meta) {
            $invoice = Invoice::whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();
            if ($invoice->status === \App\Enum\InvoiceStatusEnum::PAID->value) {
                throw new Exception('This invoice has already been paid.');
            }

            $service = $this->getPaymentService($account);

            // Resolve the customer up-front so an already-vaulted card can be
            // reused — same customer + same card must not create a new vault.
            $customer = $invoice->order ? $service->resolveOrderCustomer($invoice->order) : null;

            // The vault only exists to bill the card again later. A one-time
            // order is charged once and never rebilled, so it is a plain sale:
            // no customer vault at the gateway and no stored card.
            $shouldVault = $invoice->order !== null
                && $service->orderHasRecurring($invoice->order);

            $meta['vault_card'] = $shouldVault;

            $existingCard = $shouldVault
                ? $this->findReusableCard($customer, $invoice, $meta)
                : null;

            if ($existingCard) {
                $meta['existing_vault_id'] = $existingCard->token;
            }

            $result = $service->charge($token, $amount, $meta);
            if (! ($result['success'] ?? false)) {
                throw new Exception($result['error'] ?? 'Payment failed');
            }

            $card = $shouldVault
                ? ($existingCard ?? $this->storeCard($invoice, $result, $meta, $customer))
                : null;

            $payment = $this->storePayment($invoice, $result, $meta);

            $service->handlePaymentCompleted($payment, $card);

            return $invoice->fresh(['order', 'payments']);
        });
    }

    /**
     * Webhook template: decode, then settle the charge against either the
     * subscription it renews or the invoice it pays. Both paths end in the
     * gateway service's completion logic, so the invoice is marked paid and
     * the order status is recomputed (partial / paid) the same way as an
     * inline payment. Idempotent by transaction id.
     */
    protected function processWebhook(array $data): array
    {
        // NMI-style JSON webhooks nest the transaction under event_body.
        $body = $data['event_body'] ?? $data;
        $eventType = $data['event_type'] ?? null;

        $success = ($body['response'] ?? null) == '1'
            || ($eventType && str_contains($eventType, 'sale.success'));

        if (! $success) {
            return ['status' => 'ignored', 'reason' => 'not a successful charge'];
        }

        $subscription = $this->resolveWebhookSubscription($body);

        if (! $subscription) {
            // Not a renewal: a one-off sale reported asynchronously. Settle it
            // against its invoice so the order does not stay unpaid.
            $invoice = $this->resolveWebhookInvoice($body);

            if (! $invoice) {
                return ['status' => 'ignored', 'reason' => 'no subscription or invoice matched'];
            }

            return $this->settleInvoiceFromWebhook($invoice, $body, $data);
        }

        $subscription->loadMissing('order');
        $accountId = $subscription->payment_account_id ?? $subscription->order?->account_id;
        $account = PaymentAccount::find($accountId);
        if (! $account) {
            return ['status' => 'ignored', 'reason' => 'payment account not found'];
        }

        $service = $this->getPaymentService($account);

        DB::transaction(fn () => $service->handleRecurringCharge($subscription, [
            'transaction_id' => $this->webhookTransactionId($body),
            'amount' => $body['amount'] ?? null,
            'cc_type' => $body['cc_type'] ?? null,
            'response' => $data,
        ]));

        return ['status' => 'processed', 'type' => 'recurring'];
    }

    /**
     * Find the invoice a one-off webhook charge belongs to: the references we
     * send with the sale (orderid / merchant_defined_field_1 hold the invoice
     * uuid), falling back to a payment we already recorded for that transaction.
     */
    protected function resolveWebhookInvoice(array $payload): ?Invoice
    {
        $candidates = array_filter([
            $payload['merchant_defined_field_1'] ?? null,
            $payload['orderid'] ?? null,
            $payload['order_id'] ?? null,
        ]);

        foreach ($candidates as $uuid) {
            if ($invoice = Invoice::where('uuid', $uuid)->first()) {
                return $invoice;
            }
        }

        // Older sales carried no references — match the transaction we stored.
        $transactionId = $this->webhookTransactionId($payload);

        if ($transactionId) {
            $payment = Payment::where('transaction_id', $transactionId)->first();

            if ($payment) {
                return $payment->invoice;
            }
        }

        return null;
    }

    /**
     * Record the webhook charge against the invoice and run the shared
     * completion logic: payment + invoice go paid, and the order status is
     * recomputed from its paid invoices (partial until they cover the amount).
     */
    protected function settleInvoiceFromWebhook(Invoice $invoice, array $body, array $data): array
    {
        $account = $invoice->account;

        if (! $account) {
            return ['status' => 'ignored', 'reason' => 'invoice has no payment account'];
        }

        $service = $this->getPaymentService($account);
        $transactionId = $this->webhookTransactionId($body);

        DB::transaction(function () use ($invoice, $service, $transactionId, $body, $data) {
            // Idempotency: reuse the payment we already recorded for this
            // transaction instead of adding a second one. Completion still runs,
            // so a charge interrupted half way still lands the right statuses.
            $payment = $transactionId
                ? Payment::where('transaction_id', $transactionId)->lockForUpdate()->first()
                : null;

            if (! $payment) {
                $payment = $this->storePayment($invoice, [
                    'transaction_id' => $transactionId,
                    'cc_type' => $body['cc_type'] ?? null,
                    'status' => PaymentStatusEnum::PAID->value,
                    'response' => $data,
                ]);
            }

            $service->handlePaymentCompleted($payment);
        });

        $invoice->refresh()->loadMissing('order');

        return [
            'status' => 'processed',
            'type' => 'invoice',
            'invoice' => $invoice->uuid,
            'invoice_status' => $invoice->status,
            'order_status' => $invoice->order?->status,
        ];
    }

    /** NMI sends the id as transaction_id or transactionid depending on the event. */
    protected function webhookTransactionId(array $payload): ?string
    {
        $id = $payload['transaction_id'] ?? $payload['transactionid'] ?? null;

        return $id !== null && $id !== '' ? (string) $id : null;
    }

    /**
     * Find a card already vaulted for this customer with the same last4 + expiry
     * on this payment account, so its existing vault can be reused instead of
     * creating a duplicate one.
     */
    protected function findReusableCard(?Customer $customer, Invoice $invoice, array $meta): ?Card
    {
        if (! $customer) {
            return null;
        }

        $cardMeta = $meta['card_meta'] ?? [];
        $last4 = $cardMeta['last4'] ?? null;
        if (! $last4) {
            return null;
        }

        $expiry = $this->expiryFromMeta($cardMeta);

        return Card::where('customer_id', $customer->id)
            ->where('payment_account_id', $invoice->account_id)
            ->where('last4', $last4)
            ->whereNotNull('token')
            ->when($expiry, fn ($q) => $q->whereDate('expiry', $expiry))
            ->latest('id')
            ->first();
    }

    /**
     * Persist the vaulted card so recurring subscriptions can reuse it.
     */
    protected function storeCard(Invoice $invoice, array $result, array $meta, ?Customer $customer = null): Card
    {
        $cardMeta = $meta['card_meta'] ?? [];
        $expiry = $this->expiryFromMeta($cardMeta) ?? Carbon::now()->endOfMonth()->toDateString();

        $rawNumber = $meta['card']['number'] ?? null;
        $maskedNumber = $result['response']['cc_number'] ?? null;
        $last4 = $cardMeta['last4']
            ?? ($rawNumber ? substr($rawNumber, -4) : ($maskedNumber ? substr($maskedNumber, -4) : null));

        return Card::create([
            'payment_account_id' => $invoice->account_id,
            'customer_id' => $customer?->id,
            'token' => $result['customer_vault_id'] ?? null,
            'name' => $cardMeta['name'] ?? null,
            'last4' => $last4,
            'expiry' => $expiry,
            'extra' => [
                'cc_type' => $result['cc_type'] ?? ($cardMeta['cc_type'] ?? null),
            ],
        ]);
    }

    /**
     * Build a card expiry date (Y-m-01) from the submitted exp month/year, or
     * null when either is missing.
     */
    protected function expiryFromMeta(array $cardMeta): ?string
    {
        $month = $cardMeta['exp_month'] ?? null;
        $year = $cardMeta['exp_year'] ?? null;

        return ($month && $year)
            ? $year.'-'.str_pad($month, 2, '0', STR_PAD_LEFT).'-01'
            : null;
    }

    /**
     * Record the successful sale as a Payment against the invoice.
     */
    protected function storePayment(Invoice $invoice, array $result, array $meta = []): Payment
    {
        $cardTypeId = PaymentType::where('name', 'card')->value('id');

        $transactionId = $result['transaction_id'] ?? null;

        if ($transactionId) {
            $existing = Payment::where('transaction_id', $transactionId)->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->invoice_id !== (int) $invoice->id) {
                    throw new Exception('Gateway transaction is already assigned to another invoice.');
                }

                return $existing;
            }
        }

        return $invoice->payments()->create([
            'payment_account_id' => $invoice->account_id,
            'payment_type_id' => $invoice->payment_type_id ?? $cardTypeId,
            'gateway_id' => $invoice->account?->payment_gateway_id,
            'transaction_id' => $transactionId,
            'transaction_time' => now(),
            'amount' => $invoice->amount,
            'usd_amount' => $invoice->amount,
            // payments.type is the money direction (see TransactionTypeEnum) and
            // the lead revenue report sums on it — a customer charge is a credit.
            // 'sale' is not a valid enum value and was silently stored as ''.
            'type' => TransactionTypeEnum::CREDIT->value,
            'cc_type' => $result['cc_type'] ?? ($meta['card_meta']['cc_type'] ?? null),
            'client_ip' => $meta['client_ip'] ?? request()->ip(),
            'status' => $result['status'] ?? PaymentStatusEnum::PAID->value,
            'response' => $result['response'] ?? null,
        ]);
    }
}
