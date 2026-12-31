<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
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
            "reference_code" => $this->reference_code,
            "title" => $this->title,
            "priority" => $this->priority,
            "deadline" => $this->deadline,
            "description" => $this->description,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'parent' => $this->whenLoaded('parent', fn() => self::make($this->parent)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'service' => $this->whenLoaded('service', fn() => ServiceResource::make($this->service)),
            'responsible' => $this->whenLoaded('responsible', fn() => UserResource::make($this->responsible)),
            'assignees' => $this->whenLoaded('assignees', fn() => UserResource::collection($this->assignees)),
            'observers' => $this->whenLoaded('observers', fn() => UserResource::collection($this->observers)),
            'comments' => $this->whenLoaded('comments', fn() => TaskCommentResource::collection($this->comments)),
            'attachments' => $this->whenLoaded('comments', fn() => AttachmentResource::collection($this->attachments)),
            'logs' => $this->whenLoaded('logs', fn() => TaskLogResource::collection($this->logs)),
        ];
    }
}