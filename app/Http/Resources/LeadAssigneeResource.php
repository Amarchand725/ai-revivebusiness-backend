<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadAssigneeResource extends JsonResource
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
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            // 'assignee' => $this->whenLoaded('assignee', fn() => UserResource::make($this->assignee)),
            'assignee' => $this->assignee ? UserResource::make($this->assignee) : null,
        ];
    }
}
