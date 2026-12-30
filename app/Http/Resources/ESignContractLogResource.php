<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ESignContractLogResource extends JsonResource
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
            "signed_at" => $this->signed_at,
            "expires_at" => $this->expires_at,
            "sign_page_url" => $this->sign_page_url,
            "contract_pdf_url" => $this->contract_pdf_url,
            "payload" => $this->payload,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
        ];
    }
}