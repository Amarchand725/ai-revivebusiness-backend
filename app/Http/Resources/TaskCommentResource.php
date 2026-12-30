<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskCommentResource extends JsonResource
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
            "comment" => $this->comment,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'parent' => $this->whenLoaded('parent', fn() => TaskResource::make($this->parent)),
            'task' => $this->whenLoaded('task', fn() => TaskResource::make($this->task)),
            'author' => UserResource::make($this->author),
            'attachments' => AttachmentResource::collection($this->attachments),
        ];
    }
}