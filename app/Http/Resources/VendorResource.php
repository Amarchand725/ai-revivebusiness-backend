<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VendorResource extends JsonResource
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
            "is_partner" => $this->is_partner==1?'Yes':'No',
            "name" => $this->name,
            "contact_person" => $this->contact_person,
            "email" => $this->email,
            "phone" => $this->phone,
            "address" => $this->address,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'logo' => $this->whenLoaded('logo', fn() => AttachmentResource::make($this->logo)),
        ];
    }
}