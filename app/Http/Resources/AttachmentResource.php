<?php

namespace App\Http\Resources;

use App\Helpers\FileUploader;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttachmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */

    public function toArray(Request $request): array
    {
        $status = null;
        if($this->status==1){
            $status = 'Rejected';
        }elseif($this->status==2){
            $status = 'Resolved';
        }elseif($this->status==3){
            $status = 'Required';
        }elseif($this->status==4){
            $status = 'Pending';
        }

        return [
            'id' => $this->uuid,
            'author_type' => $this->author_type,
            'status' => $status, //1=rejected, 2=resolved, 3=required
            'type' => $this->type,
            'disk' => $this->disk,
            'title' => $this->title,
            'path' => FileUploader::getTemporaryUrl($this->path,  $this->disk ?: 's3', 10),
            'cloud_path' => $this->cloud_path,
            'width' => $this->width,
            'height' => $this->height,
            'orientation' => $this->orientation,
            'comment' => $this->comment,
            'created_at' => $this->created_at->format(DATE_FORMAT),
            'deleted_at' => $this->deleted_at?->format(DATE_FORMAT),

            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
        ];
    }
}
