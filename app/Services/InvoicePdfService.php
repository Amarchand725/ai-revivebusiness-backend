<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

class InvoicePdfService
{
    /**
     * Build the invoice PDF used by both downloads and payment emails.
     * Financial values are read from the current invoice and paid allocations.
     */
    public function make(Invoice $invoice): DomPdf
    {
        $invoice->loadMissing([
            'brand',
            'account',
            'currency',
            'order.lead',
            'order.orderServices.service',
        ]);

        $lead = $invoice->order?->lead;
        $data = [
            'invoice' => $invoice,
            'order' => $invoice->order,
            'name' => $lead?->name,
            'email' => $lead?->email,
            'phonenumber' => $lead?->phone,
            'address' => $lead?->address,
            'id' => $invoice->order?->order_number ?? $invoice->id,
            'description' => $invoice->note,
            'amount' => $invoice->amount,
            'brand' => $invoice->brand,
            'currency' => $invoice->currency?->symbol ?? '$',
            'payment_account' => $invoice->account,
        ];

        $paidAmount = (float) $invoice->allocations()
            ->whereHas('payment', fn ($query) => $query->where('status', \App\Enum\PaymentStatusEnum::PAID->value))
            ->sum('amount_applied');

        return Pdf::loadView('invoices.pdf-invoice', [
            'data' => $data,
            'paidAmount' => $paidAmount,
        ])->setPaper('a4', 'portrait');
    }
}
