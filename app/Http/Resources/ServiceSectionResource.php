<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceSectionResource extends JsonResource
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
            "title" => $this->title,
            "description" => $this->description,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'service_form' => $this->whenLoaded('serviceForm', fn() => ServiceFormResource::make($this->serviceForm)),
            'fields' => $this->whenLoaded('fields', fn() => ServiceFormFieldResource::collection($this->fields)),
        ];
    }
}
