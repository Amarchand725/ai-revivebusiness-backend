<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeamResource extends JsonResource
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
            "created_at" => $this->created_at?->format(DATE_FORMAT),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'members' => $this->whenLoaded('members', function($members){
                return $members->map(function($member){
                    return [
                        'id'=> $member->uuid,
                        'name'=> $member->name,
                        "email" => $member->email,
                        'role' => $member->pivot->role,
                        'roles' => $member->roles
                    ];
                });
            }),
        ];
    }
}