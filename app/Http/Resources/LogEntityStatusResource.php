<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LogEntityStatusResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "description" => $this->description,  
            "created_at" => $this->created_at?->format(DATE_FORMAT),
            'author' => $this->whenLoaded('author', fn() => $this->author ? UserResource::make($this->author) : null),
            'status' => $this->status ? StatusResource::make($this->status) : null,
            'lead_assignees' => $this->whenLoaded(
                'leadAssignees',
                fn() => LeadAssigneeResource::collection($this->leadAssignees)
            ),
            'meeting' => $this->whenLoaded('meeting', fn() => $this->meeting ? MeetingResource::make($this->meeting) : null),
        ];
    }
}
