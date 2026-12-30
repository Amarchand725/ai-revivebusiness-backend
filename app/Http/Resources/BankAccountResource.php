<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankAccountResource extends JsonResource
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
            "bank_name" => $this->bank_name,
            "title" => $this->title,
            "full_name" => $this->full_name,
            "account_owner" => $this->account_owner,
            "bussiness_name" => $this->bussiness_name,
            "account_type" => $this->account_type,
            "routing_number" => $this->routing_number,
            "account_number" => $this->account_number,
            "fee_deduct_other" => $this->fee_deduct_other,
            "present_transaction" => $this->present_transaction,
            "moto_transaction" => $this->moto_transaction,
            "ecom_transaction" => $this->ecom_transaction,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
        ];
    }
}
