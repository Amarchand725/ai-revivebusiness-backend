<?php

namespace App\Http\Resources;

use App\Enum\InvoiceStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->uuid,
            "custom_invoice_id" => $this->custom_invoice_id,
            "note" => $this->note,
            "amount" => $this->amount,
            "usd_amount" => $this->usd_amount,
            "expires_at" => $this->expires_at?->format(DATE_FORMAT),
            "payment_attempts" => $this->payment_attempts,
            "status" => $this->status,
            'paid_amount' => $this->whenLoaded('allocations', fn () => $this->paid_amount),
            'dues_amount' => $this->whenLoaded('allocations', fn () => $this->remaining_amount),
            "payment_url" => $this->status === InvoiceStatusEnum::PAID->value
                ? null
                : $this->paymentUrl(),
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'order' => $this->whenLoaded('order', fn() => OrderResource::make($this->order)),
            'brand' => $this->whenLoaded('brand', fn() => BrandResource::make($this->brand)),
            'company' => $this->whenLoaded('company', fn() => CompanyResource::make($this->company)),
            'currency' => $this->whenLoaded('currency', fn() => CurrencyResource::make($this->currency)),
            'account' => $this->whenLoaded('account', fn() => PaymentAccountResource::make($this->account)),
            'payment_type' => $this->whenLoaded('paymentType', fn() => PaymentTypeResource::make($this->paymentType)),
            'payments' => $this->whenLoaded('hasPayments', fn() => PaymentResource::collection($this->hasPayments)),
            'allocations' => $this->whenLoaded('allocations', fn() => PaymentAllocationResource::collection($this->allocations)),
        ];
    }

    /**
     * Payment link — served from the invoice's company (`{invoice_url}/v1/invoices/{uuid}`)
     * when the company has one configured, otherwise this system's hosted page.
     */
    protected function paymentUrl(): string
    {
        $companyUrl = $this->company?->invoice_url;

        return $companyUrl
            ? rtrim($companyUrl, '/') . '/v1/invoices/' . $this->uuid
            : url('/api/nmi/' . $this->uuid . '/pay');
    }
}
