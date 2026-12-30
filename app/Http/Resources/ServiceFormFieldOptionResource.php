<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceFormFieldOptionResource extends JsonResource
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
            "label" => $this->label,
            "value" => $this->value,
            "sort_order" => $this->sort_order,
            "is_default" => $this->is_default,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
        ];
    }
}
