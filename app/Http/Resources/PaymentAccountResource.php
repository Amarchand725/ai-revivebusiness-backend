<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentAccountResource extends JsonResource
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
            "name" => $this->name,
            "data" => $this->data,
            "descriptor" => $this->descriptor,
            "daily_limit" => $this->daily_limit,
            "monthly_limit" => $this->monthly_limit,
            "status" => $this->status,
            "max_allowed" => $this->max_allowed,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
            
            'payment_type' => $this->whenLoaded('paymentType', fn() => PaymentTypeResource::make($this->paymentType)),
            'payment_gateway' => $this->whenLoaded('paymentGateway', fn() => PaymentGatewayResource::make($this->paymentGateway)),
        ];
    }
}