<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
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
            "status" => $this->status,
            "billing_cycle" => $this->billing_cycle,
            "price" => $this->price,
            "start_date" => $this->start_date,
            "next_billing_date" => $this->next_billing_date,
            "end_date" => $this->end_date,
            "extra" => $this->extra,
            "gateway_response" => $this->gateway_response,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'order' => $this->whenLoaded('order', fn() => OrderResource::make($this->order)),
            'service' => $this->whenLoaded('service', fn() => ServiceResource::make($this->service)),
            'account' => $this->whenLoaded('account', fn() => PaymentAccountResource::make($this->account)),
            'card' => $this->whenLoaded('card', fn() => CardResource::make($this->card)),
        ];
    }
}
