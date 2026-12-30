<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskTypeResource extends JsonResource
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
            "name" => $this->name,
            "color" => $this->color,
            "description" => $this->description,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'parent' => $this->whenLoaded('parent', fn() => TaskTypeResource::make($this->parent)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
        ];
    }
}