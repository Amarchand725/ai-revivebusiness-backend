<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;

class ServiceFormSection extends Model
{
    use ModelTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'service_form_id',
        'title',
        'description',
        'sort_order',
    ];

    public function serviceForm()
    {
        return $this->belongsTo(ServiceForm::class, 'service_form_id');
    }

    public function fields()
    {
        return $this->hasMany(ServiceFormField::class, 'service_form_section_id');
    }
}
