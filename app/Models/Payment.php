<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\LogsModelActivity;

class Payment extends Model
{
    use ModelTrait, SoftDeletes, LogsModelActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    
    protected $fillable = [
        'invoice_id',
        'payment_account_id',
        'payment_type_id',
        'gateway_id',
        'account_id',
        'transaction_id',
        'transaction_time',
        'note',
        'amount',
        'revenue',
        'usd_amount',
        'document_type',
        'type',
        'response',
        'client_ip',
        'cc_type',
        'status',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'response' => 'array',
    ];

    protected $hidden = [
        'updated_at',
        'deleted_at'
    ];

    public function paymentType()
    {
        return $this->belongsTo(PaymentType::class);
    }
    
    public function paymentAccount()
    {
        return $this->belongsTo(PaymentAccount::class);
    }

    public function paymentGateway(){
        return $this->belongsTo(PaymentGateway::class, 'gateway_id');
    }

    public function invoice(){
        return $this->belongsTo(Invoice::class);
    }

     /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function invoices()
    {
        return $this->belongsToMany(
            Invoice::class,
            'payment_allocations'
        )->withPivot('amount_applied');
    }
}