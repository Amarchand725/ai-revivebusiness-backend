<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskLogResource extends JsonResource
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
            "action" => $this->action,
            "message" => $this->message,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'author' => UserResource::make($this->author),
            'task' => $this->whenLoaded('task', fn() => UserResource::make($this->task)),
        ];
    }
}
