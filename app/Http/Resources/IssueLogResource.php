<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IssueLogResource extends JsonResource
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
            "note" => $this->note,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'status' => $this->status ? StatusResource::make($this->status) : null,
            'author' => $this->author ? UserResource::make($this->author) : null,
            'assignee' => $this->assignee ? UserResource::make($this->assignee) : null,
        ];
    }
}
