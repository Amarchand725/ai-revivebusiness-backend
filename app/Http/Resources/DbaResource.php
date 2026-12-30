<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DbaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $attributeType = $this->additional['attribute_types'] ?? '';
        $previousLog    = $this->additional['previous_log'] ?? [];
        return [
            "id" => $this->uuid,
            "status" => $this->status==1?'Active':'De-active',
            "type" => $this->type,
            "name" => $this->name,
            "email" => $this->email,
            "phone" => $this->phone,
            "fax_phone" => $this->fax_phone,
            "address" => $this->address,
            "city" => $this->city,
            "zip" => $this->zip,
            "ssn" => $this->ssn,

            "submission_date" => $this->submission_date,
            "monthly_volume" => $this->monthly_volume,
            "monthly_lease" => $this->monthly_lease,
            "is_bundled" => $this->is_bundled==1?'Yes':'No',
            "processing_offered" => $this->processing_offered,
            "highest_ticket" => $this->highest_ticket,
            "fns_number_for_ebt" => $this->fns_number_for_ebt,

            "created_at" => $this->created_at?->format(DATE_FORMAT),
            'legalIn_formation' => $this->whenLoaded('legalInformation', fn() => DbaResource::make($this->legalInformation)),
            // 'process_status' => $this->whenLoaded('processStatus', fn() => StatusResource::make($this->processStatus)),
            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'merchant' => $this->whenLoaded('merchant', fn() => MerchantResource::make($this->merchant)),
            'bank_account' => $this->whenLoaded('bankAccount', fn() => BankAccountResource::make($this->bankAccount)),
            'dba_Owners' => $this->whenLoaded('dbaOwners', fn() => DbaOwnerResource::collection($this->dbaOwners)),
            'attributes' => $this->whenLoaded('attributes', fn() => AttributeResource::collection($this->attributes)),
            
            'equipments' => $this->whenLoaded('equipments', fn() => EquipmentResource::collection($this->equipments)),
            'attribute_types' => $this->when($attributeType != '', fn() => AttributeTypeResource::collection($attributeType)),
            'attachments' => $this->whenLoaded('attachments', fn() => AttachmentResource::collection($this->attachments)),
            'state' => $this->whenLoaded('state', fn() => StateResource::make($this->state)),
            'users' => UserResource::collection($this->whenLoaded('users')),
            'last_status_log' => $this->whenLoaded('lastStatusLog', fn() => LogEntityStatusResource::make($this->lastStatusLog)),
            'status_logs' => $this->whenLoaded('statusLogs', fn() => LogEntityStatusResource::collection($this->statusLogs)),
            'previous_log' => $this->when($previousLog != '', fn() => DbaResource::collection($previousLog)),
        ];
    }
}