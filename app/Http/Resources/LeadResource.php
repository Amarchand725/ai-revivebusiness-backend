<?php

namespace App\Http\Resources;

use App\Models\Source;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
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
            "brand_id" => $this->brand_id,
            "dba_name" => $this->dba_name,
            "name" => $this->name,
            "email" => $this->email,  
            "phone" => $this->phone,  
            "address" => $this->address,  
            "description" => $this->description,  
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'source' => $this->whenLoaded('source', fn() => SourceResource::make($this->source)),
            'brand' => $this->whenLoaded('brand', fn() => BrandResource::make($this->brand)),
            'company' => $this->whenLoaded('company', fn() => CompanyResource::make($this->company)),
            'country' => $this->whenLoaded('country', fn() => CountryResource::make($this->country)),
            'last_status_log' => $this->whenLoaded('lastStatusLog', fn() => LogEntityStatusResource::make($this->lastStatusLog)),
            'status_logs' => $this->whenLoaded('statusLogs', fn() => LogEntityStatusResource::collection($this->statusLogs)),
            'attachments' => $this->whenLoaded('attachments', fn() => AttachmentResource::collection($this->attachments)),
            'dba' => $this->whenLoaded('dba', fn() => DbaResource::make($this->dba)),
            'issue' => $this->whenLoaded('issue', fn() => IssueResource::make($this->issue)),
            'assignees' => $this->whenLoaded('assignees', fn() => UserResource::collection($this->assignees)),
            'meetings' => $this->whenLoaded('meetings', fn() => MeetingResource::collection($this->meetings)),
            'orders' => $this->whenLoaded('orders', fn() => OrderResource::collection($this->orders)),
            'tasks' => $this->whenLoaded('tasks', fn() => TaskResource::collection($this->tasks)),
        ];
    }
}