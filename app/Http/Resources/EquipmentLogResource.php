<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentLogResource extends JsonResource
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
            "note" => $this->note,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'activation_status' => $this->whenLoaded('activationStatus', fn() => StatusResource::make($this->activationStatus)),
            'equipment' => $this->whenLoaded('equipment', fn() => EquipmentResource::make($this->equipment)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
        ];
    }
}