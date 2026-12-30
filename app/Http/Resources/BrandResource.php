<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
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
            "type" => $this->type,
            "url" => $this->url,
            "address" => $this->address,
            "invoice_limit" => $this->invoice_limit,
            "ip_address" => $this->ip_address,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'brand_category' => $this->whenLoaded('brandCategory', fn() => BrandCategoryResource::make($this->brandCategory)),
            'payment_accounts' => $this->whenLoaded('paymentAccounts', fn() => PaymentAccountResource::collection($this->paymentAccounts)),
        ];
    }
}
