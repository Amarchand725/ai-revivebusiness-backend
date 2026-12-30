<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandPaymentAccountResource extends JsonResource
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
            "status" => $this->status==1?'Active':'Inactive',
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'payment_accounts' => PaymentAccountResource::make($this->paymentAccount),
        ];
    }
}