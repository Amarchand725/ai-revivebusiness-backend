<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CallRecordResource extends JsonResource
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
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'recordings' => $this->whenLoaded('recordings', fn() => AttachmentResource::collection($this->recordings)),
        ];
    }
}