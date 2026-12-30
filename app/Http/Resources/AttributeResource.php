<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttributeResource extends JsonResource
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
            "content" => $this->content,
            "type" => $this->type,
            "options" => $this->options,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
            "attribute_value" => $this->whenLoaded('attributeValue', fn() => $this->attributeValue?->value),
        ];
    }
}
