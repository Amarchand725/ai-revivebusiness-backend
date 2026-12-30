<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;

class ServiceFormFieldOption extends Model
{
    use ModelTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'service_form_field_id',
        'label',
        'value',
        'sort_order',
        'is_default',
    ];

    public function serviceFormField()
    {
        return $this->belongsTo(ServiceFormField::class, 'service_form_field_id');
    }
}
