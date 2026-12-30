<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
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
            "is_popular" => $this->is_popular ? true:false,
            "is_approved" => $this->is_approved ? true:false,
            "service_category_id" => $this->service_category_id,
            "name" => $this->name,
            "description" => $this->description,
            "internal_charges" => $this->internal_charges,
            "external_charges" => $this->external_charges,
            "is_recurring" => (bool) $this->is_recurring,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'service_category' => $this->whenLoaded('serviceCategory', fn() => ServiceCategoryResource::make($this->serviceCategory)),
            'service_form' => $this->whenLoaded('serviceForm', fn() => ServiceFormResource::make($this->serviceForm)),
            'requirements' => $this->whenLoaded('requirements', fn() => ServiceRequirementResource::collection($this->requirements)),
            'related_services' => $this->whenLoaded(
                'relatedServices',
                fn () => ServiceResource::collection($this->relatedServices)
            ),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
        ];
    }
}
