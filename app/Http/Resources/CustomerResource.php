<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'lead_id' => $this->lead_id ?? null,
            'onesignal_player_id' => $this->onesignal_player_id ?? null,
            'username' => $this->username,
            'name' => $this->name,
            'email' => $this->email,
            'is_subscribed' => $this->is_subscribed,
            'gender' => $this->gender,
            'dob' => $this->dob,
            'phone' => $this->phone,
            'enable_two_factor' => $this->two_factor ? true : false,
            'enable_notification' => $this->notification ? true : false,
            'email_verified_at' =>  $this->email_verified_at?->format(DATE_FORMAT),
            'phone_verified_at' =>  $this->phone_varified_at?->format(DATE_FORMAT),
            'created_at' => $this->created_at->format(DATE_FORMAT),
            'deleted_at' => $this->deleted_at?->format(DATE_FORMAT),
            'avatar' => $this->whenLoaded('avatar', fn() => AttachmentResource::make($this->avatar)),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'permissions' => PermissionResource::collection($this->whenLoaded('permissions')),
            'roles' => $this->roles ? RoleResource::collection($this->roles) : null,
            'lead' => $this->whenLoaded('lead', fn() => LeadResource::make($this->lead)),
            'company' => $this->whenLoaded('company', fn() => CompanyResource::make($this->company)),
        ];
    }
}
