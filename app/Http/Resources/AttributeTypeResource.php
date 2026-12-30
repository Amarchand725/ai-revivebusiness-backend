<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttributeTypeResource extends JsonResource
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
            "name" => $this->name,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            // Only include attributes if they're loaded and not empty
            "attributes" => $this->whenLoaded('attributes', fn() => AttributeResource::collection($this->attributes)),
        ];
    }
}
