<?php

namespace App\Http\Resources;

use App\Models\IssueLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IssueResource extends JsonResource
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
            "model_type" => $this->model_type,
            "title" => $this->title,
            "description" => $this->description,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'last_issue_log' => $this->whenLoaded('lastIssueLog', fn() => IssueLogResource::make($this->lastIssueLog)),
            'issue_logs' => $this->whenLoaded('issueLogs', fn() => IssueLogResource::collection($this->issueLogs)),
        ];
    }
}