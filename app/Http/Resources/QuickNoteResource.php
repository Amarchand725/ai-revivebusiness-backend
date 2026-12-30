<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuickNoteResource extends JsonResource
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
            "type" => $this->type,
            "note" => $this->note,
            "is_completed" => $this->is_completed==1?true:false,
            "completed_at" => $this->completed_at,
            "is_pinned" => $this->is_pinned==1?true:false,
            "pinned_at" => $this->pinned_at,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'attachments' => $this->whenLoaded('attachments', fn() => AttachmentResource::collection($this->attachments)),
        ];
    }
}