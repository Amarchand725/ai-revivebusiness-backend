<?php

namespace App\Http\Resources;

use App\Helpers\Encrypt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShareableLinkResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $shareableUrl = config('app.client_portal_url') . '/verify/' . $this->uuid;

        return [
            "id" => $this->uuid,
            "shareable_url" => $shareableUrl,
            "password" => Encrypt::decrypt($this->password),
            "expires_at" => $this->expires_at,
            "status" => $this->status==1?'Active':'De-active',
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
        ];
    }
}