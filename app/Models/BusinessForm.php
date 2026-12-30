<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessForm extends Model
{
    use ModelTrait, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        // Client Information
        'service_id',
        'client_name',
        'client_email',
        'client_email_password',
        'client_phone',
        'client_ssn',
        'client_physical_address',
        'llc_name',
        'nature_of_job',

        // Personal Information
        'full_name',
        'personal_phone_number',
        'personal_email',
        'date_of_birth',
        'personal_ssn_number',
        'residential_address',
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

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
