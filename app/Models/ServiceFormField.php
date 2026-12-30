<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;

class ServiceFormField extends Model
{
    use ModelTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'service_form_section_id',
        'key',
        'label',
        'type',
        'placeholder',
        'help_text',
        'default_value',
        'validation',
        'required',
        'width',
        'is_active',
        'sort_order',
    ];

    public function serviceFormSection()
    {
        return $this->belongsTo(ServiceFormSection::class, 'service_form_section_id');
    }

    public function options()
    {
        return $this->hasMany(ServiceFormFieldOption::class, 'service_form_field_id');
    }
}
