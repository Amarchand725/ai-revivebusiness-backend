<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Str;

class Order extends Model
{
    use ModelTrait, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'lead_id',
        'company_id',
        'brand_id',
        'customer_id',
        'currency_id',
        'account_id',
        'payment_type_id',
        'service_plan_id',
        'order_number',
        'state',
        'city',
        'status',
        'sale_type',
        'state_fee',
        'amount',
        'zip',
        'address',
        'note',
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

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_number ??= static::generateOrderNumber();
        });
    }

    public static function generateOrderNumber(): string
    {
        do {
            $orderNumber = (string) random_int(100000, 999999);
        } while (static::where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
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

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id', 'id');
    }

    public function servicePlan()
    {
        return $this->belongsTo(ServicePlan::class, 'service_plan_id', 'id');
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class, 'order_id', 'id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'order_id', 'id');
    }

    public function orderServices()
    {
        return $this->hasMany(OrderService::class, 'order_id', 'id');
    }
    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'model');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'order_id', 'id');
    }

    /**
     * Create an invoice for this order, defaulting the shared fields
     * (currency/company/brand/account) from the order. Used by both the
     * order-invoice flow and recurring subscription charges.
     */
    public function createInvoiceRecord(array $attributes): Invoice
    {
        return $this->invoices()->create(array_merge([
            'currency_id' => $this->currency_id,
            'company_id' => $this->company_id,
            'brand_id' => $this->brand_id,
            'account_id' => $this->account_id,
            'status' => 'unpaid',
        ], $attributes));
    }
}
