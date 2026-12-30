<?php

namespace App\Services;

use App\Enum\InvoiceStatusEnum;
use App\Enum\OrderStatusEnum;
use App\Enum\PaymentStatusEnum;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;

class PaymentReconciliationService
{
    public function reconcileInvoice(Invoice $invoice): Invoice
    {
        if (in_array($invoice->status, [
            InvoiceStatusEnum::CANCELLED->value,
            InvoiceStatusEnum::VOIDED->value,
        ], true)) {
            return $invoice;
        }

        $allocations = $invoice->allocations()->with('payment')->get();
        $valid = $allocations->filter(
            fn ($allocation) => $allocation->payment?->status === PaymentStatusEnum::PAID->value
        );
        $paid = round((float) $valid->sum('amount_applied'), 2);
        $total = round((float) $invoice->amount, 2);

        $status = match (true) {
            $paid >= $total && $total > 0 => InvoiceStatusEnum::PAID->value,
            $paid > 0 => InvoiceStatusEnum::PARTIAL->value,
            $allocations->contains(fn ($allocation) => $allocation->payment?->status === PaymentStatusEnum::CHARGEBACK->value) => InvoiceStatusEnum::CHARGEBACK->value,
            $allocations->contains(fn ($allocation) => $allocation->payment?->status === PaymentStatusEnum::REFUNDED->value) => InvoiceStatusEnum::REFUNDED->value,
            default => InvoiceStatusEnum::UNPAID->value,
        };

        $invoice->update(['status' => $status]);
        $invoice->order?->loadMissing('invoices.allocations.payment');

        if ($invoice->order) {
            $this->reconcileOrder($invoice->order);
        }

        return $invoice->refresh();
    }

    public function reconcileOrder(Order $order): Order
    {
        if (in_array($order->status, [
            OrderStatusEnum::CANCELLED->value,
            OrderStatusEnum::VOIDED->value,
        ], true)) {
            return $order;
        }

        $isRecurring = $order->subscriptions()->exists()
            || $order->orderServices()->where('is_recurring', true)->exists();

        if ($isRecurring) {
            $order->update(['status' => OrderStatusEnum::PARTIAL->value]);

            return $order->refresh();
        }

        $paid = $order->invoices()
            ->whereNotIn('status', [InvoiceStatusEnum::CANCELLED->value, InvoiceStatusEnum::VOIDED->value])
            ->with('allocations.payment')
            ->get()
            ->flatMap->allocations
            ->filter(fn ($allocation) => $allocation->payment?->status === PaymentStatusEnum::PAID->value)
            ->sum('amount_applied');

        $status = $paid >= (float) $order->amount && (float) $order->amount > 0
            ? OrderStatusEnum::PAID->value
            : ($paid > 0 ? OrderStatusEnum::PARTIAL->value : OrderStatusEnum::UNPAID->value);

        $order->update(['status' => $status]);

        return $order->refresh();
    }

    public function allocate(Payment $payment, Invoice $invoice, float $amount): void
    {
        $payment->allocations()->firstOrCreate(
            ['invoice_id' => $invoice->id],
            ['amount_applied' => round($amount, 2)]
        );
    }
}
