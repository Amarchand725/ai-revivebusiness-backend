<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\LogsModelActivity;

class PaymentHistory extends Model
{
    use LogsModelActivity;

    protected $fillable = [
        'payment_id',
        'user_id',
        'invoice_id',
        'transaction_id',
        'amount',
        'payment_status_date',
        'payment_status_reason',
        'payment_status_id',
        'refund_amount',
        'refund_date',
        'user_ip',
        'payment_status',
        'transaction_time',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'id');
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
