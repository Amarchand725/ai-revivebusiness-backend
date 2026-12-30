<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Traits\ModelTrait;
use App\Models\Traits\LogsModelActivity;

class Log extends Model
{
    use ModelTrait, HasFactory, LogsModelActivity;

    protected static $logAttributes = ['*'];

    protected $fillable = [
        'log_name',
        'description',
        'causer_type',
        'causer_id',
        'properties',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
