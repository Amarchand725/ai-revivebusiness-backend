<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\LogsModelActivity;

class Invoice extends Model
{
    use ModelTrait, SoftDeletes, LogsModelActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id',
        'custom_invoice_id',
        'currency_id',
        'account_id',
        'company_id',
        'brand_id',
        'payment_type_id',
        'note',
        'amount',
        'usd_amount',
        'expires_at',
        'payment_attempts',
        'last_payment_attempt_at',
        'status',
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

    protected $casts = [
        'expires_at' => 'datetime',
        'last_payment_attempt_at' => 'datetime',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function account()
    {
        return $this->belongsTo(PaymentAccount::class, 'account_id', 'id');
    }

    public function paymentType()
    {
        return $this->belongsTo(PaymentType::class, 'payment_type_id', 'id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'invoice_id', 'id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'invoice_id', 'id');
    }

    public function successPayments()
    {
        return $this->hasMany(Payment::class, 'invoice_id', 'id')->where('status', \App\Enum\PaymentStatusEnum::PAID->value);
    }

    public function hasPayments()
    {
        return $this->hasMany(Payment::class);
    }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getPaidAmountAttribute()
    {
        if ($this->relationLoaded('allocations')) {
            return $this->allocations
                ->filter(fn ($allocation) => $allocation->payment?->status === \App\Enum\PaymentStatusEnum::PAID->value)
                ->sum('amount_applied');
        }

        return $this->allocations()
            ->whereHas('payment', fn ($query) => $query->where('status', \App\Enum\PaymentStatusEnum::PAID->value))
            ->sum('amount_applied');
    }

    public function getRemainingAmountAttribute()
    {
        return $this->amount - $this->paid_amount;
    }

    public function leadService(){
        return $this->hasOne(LeadService::class, 'invoice_id', 'id');
    }
}
