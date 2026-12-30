<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DbaOwnerResource extends JsonResource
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
            "full_name" => $this->full_name,
            "email" => $this->email,
            "number" => $this->number,
            "ssn" => $this->ssn,
            "ownership_percentage" => $this->ownership_percentage,
            "designation" => $this->designation,
            "doj" => $this->doj,
            "address" => $this->address,
            "city" => $this->city,
            "state" => $this->state,
            "zip" => $this->zip,
            "license_no" => $this->license_no,
            "license_expiry_date" => $this->license_expiry_date,
            "license_state" => $this->license_state,
            "is_manager" => $this->is_manager,
            "is_authorized" => $this->is_authorized,
            "bankrupt" => $this->bankrupt,
            "bankrupt_date" => $this->bankrupt_date,
            "owners_terminated_bankcards" => $this->owners_terminated_bankcards,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
        ];
    }
}
