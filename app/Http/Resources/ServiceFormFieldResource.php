<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceFormFieldResource extends JsonResource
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
            "key" => $this->key,
            "label" => $this->label,
            "type" => $this->type,
            "placeholder" => $this->placeholder,
            "help_text" => $this->help_text,
            "default_value" => $this->default_value,
            "validation" => $this->validation,
            "required" => $this->required,
            "width" => $this->width,
            "is_active" => $this->is_active,
            "sort_order" => $this->sort_order,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'options' => $this->whenLoaded('options', fn() => ServiceFormFieldOptionResource::collection($this->options)),
        ];
    }
}
