<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderServiceResource extends JsonResource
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
            "price" => $this->price,
            "is_recurring" => (bool) $this->is_recurring,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'service' => ServiceResource::make($this->service),
        ];
    }
}
