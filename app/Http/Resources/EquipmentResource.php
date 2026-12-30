<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentResource extends JsonResource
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
            "tracking_id" => $this->tracking_id,
            "sku_number" => $this->sku_number,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
            'dba' => $this->whenLoaded('dba', fn() => DbaResource::make($this->dba)),
            'equipment_type' => $this->whenLoaded('equipmentType', fn() => EquipmentTypeResource::make($this->equipmentType)),
            'equipment_model' => $this->whenLoaded('equipmentModel', fn() => EquipmentModelResource::make($this->equipmentModel)),
            'manufacturer' => $this->whenLoaded('manufacturer', fn() => ManufacturerResource::make($this->manufacturer)),
            'equipment_last_Log' => $this->whenLoaded('equipmentLastLog', fn() => EquipmentLogResource::make($this->equipmentLastLog)),
            'equipment_logs' => $this->whenLoaded('equipmentLogs', fn() => EquipmentLogResource::collection($this->equipmentLogs)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
        ];
    }
}