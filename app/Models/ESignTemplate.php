<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;

class ESignTemplate extends Model
{
    use ModelTrait;

    protected $fillable = [
        'template_id',
        'status_id',
        'title',
        'template_created_at',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }
}
