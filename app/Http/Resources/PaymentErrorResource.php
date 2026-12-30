<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentErrorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"=> $this->uuid ?? $this->id,
            "customer_ip"=> $this->customer_ip,
            "error"=> $this->error,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
            "invoice"=> $this->whenLoaded('invoice', fn() => InvoiceResource::make($this->invoice)),
        ];
    }
}