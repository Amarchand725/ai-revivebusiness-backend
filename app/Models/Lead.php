<?php

namespace App\Models;

use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\NotifiesUsers;

class Lead extends Model
{
    use ModelTrait, SoftDeletes, LogsModelActivity, NotifiesUsers;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'source_id',
        'brand_id',
        'company_id',
        'country_id',
        'team_id',
        'dba_name',
        'name',
        'email',
        'phone',
        'address',
        'description',
        'created_at',
        'updated_at'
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

    public function assignees()
    {
        return $this->morphToMany(User::class, 'model', 'entity_relationships');
    }

    public function statusLogs()
    {
        return $this->morphMany(LogEntityStatus::class, 'model');
    }

    public function lastStatusLog()
    {
        return $this->morphOne(LogEntityStatus::class, 'model')->latestOfMany();
    }

    public function source()
    {
        return $this->belongsTo(Source::class, 'source_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function meeting()
    {
        return $this->belongsTo(Meeting::class, 'lead_id');
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'model');
    }

    public function dba(){
        return $this->hasOne(Dba::class, 'lead_id', 'id');
    }

    public function issue()
    {
        return $this->morphOne(Issue::class, 'model')->latestOfMany();
    }

    public function team()
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    public function leadQuizAnswer(){
        return $this->hasOne(LeadQuizAnswer::class, 'lead_id', 'id');
    }

    public function invoices()
    {
        return $this->hasManyThrough(Invoice::class, Order::class);
    }

    public function firstInvoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function services()
    {
        return $this->belongsToMany(
            Service::class,
            'lead_services',
            'lead_id',
            'service_id'
        );
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function shareableLink()
    {
        return $this->hasOne(ShareableLink::class, 'lead_id');
    }

    public function customer()
    {
        return $this->hasOne(Customer::class, 'lead_id', 'id');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
