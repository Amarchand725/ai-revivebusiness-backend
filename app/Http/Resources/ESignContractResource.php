<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ESignContractResource extends JsonResource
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
            "contract_api_id" => $this->contract_api_id,
            "signer_api_id" => $this->signer_api_id,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'e_sign_template' => $this->whenLoaded('eSignTemplate', fn() => ESignContractResource::make($this->eSignTemplate)),
            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'e_sign_contract_log' => $this->whenLoaded('latestESignContractLog', fn() => ESignContractLogResource::make($this->latestESignContractLog)),
            'e_sign_contract_logs' => $this->whenLoaded('eSignContractLogs', fn() => ESignContractLogResource::collection($this->eSignContractLogs)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
        ];
    }
}