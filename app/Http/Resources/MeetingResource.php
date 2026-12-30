<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeetingResource extends JsonResource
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
            "time_zone" => $this->time_zone,
            "start_date_time" => $this->start_date_time,
            "end_date_time" => $this->end_date_time,
            "description" => $this->description,
            "google_event_url" => $this->google_event_url,
            "google_sync_status" => $this->google_sync_status,
            "google_error_message" => $this->google_error_message,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'attendees' => $this->whenLoaded('attendees', fn() => UserResource::collection($this->attendees)),
        ];
    }
}
