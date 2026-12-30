<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;

class LeadAssignee extends Model
{
    use ModelTrait;
    
    protected $fillable = ['assignee_id', 'created_at'];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
