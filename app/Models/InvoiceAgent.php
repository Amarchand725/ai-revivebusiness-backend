<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceAgent extends Model
{
    protected $fillable = [
        'invoice_id',
        'agent_id',
        'amount',
    ];
}
