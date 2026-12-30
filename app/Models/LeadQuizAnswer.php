<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadQuizAnswer extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'lead_id',
        'lead_quiz_id',
        'answer',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'updated_at',
        'deleted_at'
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function leadQuiz()
    {
        return $this->belongsTo(LeadQuiz::class, 'lead_quiz_id');
    }
}
