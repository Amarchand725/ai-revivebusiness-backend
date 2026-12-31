<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ActivityLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */

    public function toArray($request)
    {
        $subject = $this->subject;
        $causer = $this->causer;

        $attributes = $this->properties['attributes'] ?? [];

        if ($subject) {
            $attributes = $this->resolveAttributes($subject, $attributes);
            if(isset($attributes['created_at'])){
                $attributes['created_at'] = date('Y-m-d h:i A', strtotime($attributes['created_at']));
            }
            if(isset($attributes['updated_at'])){
                $attributes['updated_at'] = date('Y-m-d h:i A', strtotime($attributes['updated_at']));
            }
            if(isset($attributes['password'])){
                $attributes['password'] = 'Password Changed';
            }
        }

        return [
            'id' => $this->id,
            'log_name' => $this->log_name,
            'event' => $this->event,
            'subject_type' => $this->subject_type,
            'description' => $this->description,
            'causer' => $causer ? [
                'id' => $causer->id,
                'name' => $causer->name,
            ] : NULL,
            'subject_test' => $subject,
            'subject' => $subject ? [
                'id'   => $subject->id,
                'type' => $subject->model_type ?? $subject->business_type ?? $subject->bank_name ?? null,
                'name' => $subject->full_name ?? $subject->name ?? $subject->title ?? $subject->model->name ?? $subject->business_name ?? null,
            ] : NULL,
            'properties' => [
                'attributes' => $attributes
            ],
            'created_at' => $this->created_at->format(DATE_FORMAT),
            'time_ago' => $this->created_at->diffForHumans(),
        ];
    }

    protected function resolveAttributes($subject, $attributes)
    {
        // Loop through attributes
        foreach ($attributes as $key => $value) {
            
            // Skip if value is null or not *_id
            if (!str_ends_with($key, '_id') || !$value || empty($relation)) continue;

            // Remove _id
            $relationKey = str_replace('_id', '', $key);

            // Convert snake_case to camelCase
            $relation = Str::camel($relationKey);

            if (method_exists($subject, $relation)) {
                $related = $subject->$relation;

                // Replace id with object
                if ($related) {
                    $attributes[$relation] = [
                        'id' => $related->id,
                        'name' => $related->name ?? $related->title ?? null,
                    ];
                }

                unset($attributes[$key]);
            }
        }

        return $attributes;
    }
}
