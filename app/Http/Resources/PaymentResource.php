<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"=> $this->uuid,
            "transaction_id"=> $this->transaction_id,
            "transaction_date_time"=> $this->transaction_time,
            "amount"=> $this->amount,
            "revenue"=> $this->revenue,
            "client_ip"=> $this->client_ip,
            "note"=> $this->note,
            "type"=> $this->type,
            "cc_type"=> $this->cc_type,
            "status"=> $this->status,
            "invoice"=> $this->whenLoaded('invoice', fn() => InvoiceResource::make($this->invoice)),
            "payment_type"=> $this->whenLoaded('paymentType', fn() => PaymentTypeResource::make($this->paymentType)),
            "payment_gateway"=> $this->whenLoaded('paymentGateway', fn() => PaymentGatewayResource::make($this->paymentGateway)),
        ];
    }
}