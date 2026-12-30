<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceStatePriceResource extends JsonResource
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
            "government_fee" => $this->government_fee,
            "description" => $this->description,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'state' => $this->whenLoaded('state', fn() => StateResource::make($this->state)),
            'service_plan' => $this->servicePlan ? ServicePlanResource::make($this->servicePlan) : null,
            'service' => $this->whenLoaded('service', fn() => ServiceResource::make($this->service)),
            'currency' => $this->whenLoaded('currency', fn() => CurrencyResource::make($this->currency)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
        ];
    }
}
