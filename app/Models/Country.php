<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Country extends Model
{
    use ModelTrait, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'updated_at',
        'deleted_at',

    ];

    // public function state(){
    //     return $this->hasOne(State::class,"id","state_id");
    // }

    // public function states(){
    //     return $this->hasMany(State::class,"id","state_id");
    // }

    public function states()
    {
        return $this->hasMany(State::class, 'country_id', 'id');
    }

    // Country has many Cities THROUGH States
    public function cities()
    {
        return $this->hasManyThrough(
            City::class,
            State::class,
            'country_id',  // Foreign key in states table (states.country_id)
            'state_id',    // Foreign key in cities table (cities.state_id)
            'id',          // Primary key in countries table (countries.id)
            'id'           // Primary key in states table (states.id)
        );
    }
}
