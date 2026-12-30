<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceFormResource extends JsonResource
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
            "description" => $this->description,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'service' => $this->whenLoaded('service', fn() => ServiceResource::make($this->service)),
            'sections' => $this->whenLoaded('sections', fn() => ServiceSectionResource::collection($this->sections)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
        ];
    }
}