<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use ModelTrait, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'status_id',
        'service_category_id',
        'is_popular',
        'name',
        'internal_charges',
        'external_charges',
        'is_recurring',
        'description',
        'is_approved'
    ];

    protected $casts = [
        'is_recurring' => 'boolean',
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

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }
    
    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function requirements()
    {
        return $this->hasMany(ServiceRequirement::class, 'service_id', 'id');
    }

    public function relatedServices()
    {
        return $this->hasMany(Service::class, 'service_category_id', 'service_category_id')
            ->where('id', '!=', $this->id);
    }

    public function serviceForm()
    {
        return $this->hasOne(ServiceForm::class, 'service_id');
    }
}
