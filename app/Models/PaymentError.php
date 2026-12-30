<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\LogsModelActivity;

class PaymentError extends Model
{
    use SoftDeletes, LogsModelActivity;

    protected $guarded = [];

    public function invoice(){
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
