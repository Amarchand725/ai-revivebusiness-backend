<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessFormResource extends JsonResource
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
            "client_name" => $this->client_name,
            "client_email" => $this->client_email,
            "client_phone" => $this->client_phone,
            "client_ssn" => $this->client_ssn,
            "client_physical_address" => $this->client_physical_address,
            "llc_name" => $this->llc_name,
            "nature_of_job" => $this->nature_of_job,
            "full_name" => $this->full_name,
            "personal_phone_number" => $this->personal_phone_number,
            "personal_email" => $this->personal_email,
            "date_of_birth" => $this->date_of_birth,
            "personal_ssn_number" => $this->personal_ssn_number,
            "residential_address" => $this->residential_address,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'service' => $this->whenLoaded('service', fn() => ServiceResource::make($this->service)),
        ];
    }
}