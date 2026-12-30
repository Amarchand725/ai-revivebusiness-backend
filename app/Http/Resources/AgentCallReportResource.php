<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgentCallReportResource extends JsonResource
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
            "no_of_dials" => $this->no_of_dials,
            "answered_calls" => $this->answered_calls,
            "interested_leads" => $this->interested_leads,
            "call_duration" => $this->call_duration,
            "report_date" => $this->report_date,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'assigned_number' => $this->whenLoaded('assignedNumber', fn() => AssignedNumberResource::make($this->assignedNumber)),
            'agent' => $this->whenLoaded('agent', fn() => UserResource::make($this->agent)),
        ];
    }
}