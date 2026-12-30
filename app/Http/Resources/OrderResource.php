<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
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
            "order_number" => $this->order_number,
            "status" => $this->status,
            "sale_type" => $this->sale_type,
            "amount" => $this->amount,
            "zip" => $this->zip,
            "state" => $this->state,
            "city" => $this->city,
            "address" => $this->address,
            "note" => $this->note,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'company' => $this->whenLoaded('company', fn() => CompanyResource::make($this->company)),
            'brand' => $this->whenLoaded('brand', fn() => BrandResource::make($this->brand)),
            'customer' => $this->whenLoaded('customer', fn() => CustomerResource::make($this->customer)),
            'currency' => $this->whenLoaded('currency', fn() => CurrencyResource::make($this->currency)),
            'account' => $this->whenLoaded('account', fn() => PaymentAccountResource::make($this->account)),
            'payment_type' => $this->whenLoaded('paymentType', fn() => PaymentTypeResource::make($this->paymentType)),
            'service_plan' => $this->whenLoaded('servicePlan', fn() => ServicePlanResource::make($this->servicePlan)),
            'services' => $this->whenLoaded('orderServices', fn() => OrderServiceResource::collection($this->orderServices)),
            'subscriptions' => $this->whenLoaded('subscriptions', fn() => SubscriptionResource::collection($this->subscriptions)),
            'invoices' => $this->whenLoaded('invoices', fn() => InvoiceResource::collection($this->invoices)),
            'attachments' => $this->whenLoaded('attachments', fn() => AttachmentResource::collection($this->attachments)),
        ];
    }
}
