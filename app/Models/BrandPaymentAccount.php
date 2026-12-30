<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\LogsModelActivity;

/**
 * Pure pivot between brands and payment accounts.
 *
 * 2026_08_06_120000_reduce_brand_payment_accounts_to_pivot dropped id, uuid,
 * author_id, priority, status, timestamps and deleted_at from this table, so
 * SoftDeletes/timestamps must be off here — otherwise every read adds a
 * `deleted_at is null` clause and fails with "Unknown column".
 */
class BrandPaymentAccount extends Model
{
    use ModelTrait, LogsModelActivity;

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'brand_id',
        'payment_account_id',
    ];

    public function paymentAccount()
    {
        return $this->belongsTo(PaymentAccount::class, 'payment_account_id');
    }
}