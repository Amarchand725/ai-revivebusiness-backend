<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignedNumberResource extends JsonResource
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
            "phone_number" => $this->phone_number,
            "country_code" => $this->country_code,
            "label" => $this->label,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'user' => $this->whenLoaded('user', fn() => UserResource::make($this->user)),
        ];
    }
}