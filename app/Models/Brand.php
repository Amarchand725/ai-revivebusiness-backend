<?php

namespace App\Models;

use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use ModelTrait, SoftDeletes, LogsModelActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'brand_category_id',
        'payment_account_id',
        'type',
        'name',
        'logo',
        'url',
        'address',
        'invoice_limit',
        'ip_address',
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

    public function brandCategory()
    {
        return $this->belongsTo(BrandCategory::class, 'brand_category_id');
    }

    public function paymentAccounts()
    {
        return $this->belongsToMany(PaymentAccount::class,'brand_payment_accounts');
    }

    /**
     * The brand's usable merchant accounts. Columns are table-qualified because
     * both sides of the pivot carry `id` and `status`.
     */
    public function activePaymentAccounts()
    {
        return $this->paymentAccounts()->where('payment_accounts.status', 'active');
    }


}
