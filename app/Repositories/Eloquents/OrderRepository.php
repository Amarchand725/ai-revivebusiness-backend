<?php

namespace App\Repositories\Eloquents;

use App\Support\DashboardDrilldown;
use App\Enum\BillingCycleEnum;
use App\Enum\OrderStatusEnum;
use App\Enum\SubscriptionStatusEnum;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\OrderResource;
use App\Models\Brand;
use App\Models\Order;
use App\Models\PaymentType;
use App\Models\Service;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class OrderRepository extends BaseRepository implements OrderRepositoryContract
{
    protected array $defaultRelations = ['lead', 'brand'];

    protected array $showRelations = [
        'orderServices.service', 'subscriptions.service', 'lead',
        'company', 'brand', 'customer', 'currency', 'invoices.company',
    ];

    public function __construct(Order $model)
    {
        parent::__construct($model, OrderResource::class);
    }

    /**
     * Store order with line items for every service and a pending
     * subscription for each recurring service.
     * Order amount is always the sum of service prices.
     */
    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload, ['services', 'amount', 'status']);
        $model->amount = $payload['amount'] ?? collect($payload['services'])->sum('price');
        $model->status = OrderStatusEnum::UNPAID->value;
        $model->save();

        $this->syncServices($model, $payload);
        $this->syncInvoices($model, $payload);

        $model->load($this->showRelations);

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['services', 'invoices', 'status']);
        $servicesChanged = array_key_exists('services', $payload) && is_array($payload['services']);
        $model->save();

        if ($servicesChanged) {
            $this->syncServices($model, $payload);
        }

        if ($servicesChanged || array_key_exists('invoices', $payload)) {
            $hasFinancialActivity = $model->invoices()->whereHas('payments')->exists()
                || $model->invoices()->whereHas('allocations')->exists()
                || $model->subscriptions()->where('status', '!=', SubscriptionStatusEnum::PENDING->value)->exists();

            if ($hasFinancialActivity) {
                throw new \LogicException('Invoices cannot be replaced after payment or subscription activity.');
            }

            $model->invoices()->forceDelete();
            $this->syncInvoices($model, $payload);
        }

        $model->load($this->showRelations);

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * A subscription requires both a recurring-capable service and a recurring
     * billing cycle. Recurring-capable services may also be purchased once.
     */
    protected function syncServices(Order $order, array $payload): void
    {
        $serviceIds = collect($payload['services'])->pluck('id')->all();
        $recurringServiceIds = Service::whereIn('id', $serviceIds)
            ->where('is_recurring', true)
            ->pluck('id')
            ->all();

        $keep = $serviceIds ?: [0];
        $order->orderServices()->whereNotIn('service_id', $keep)->forceDelete();
        $order->subscriptions()->whereNotIn('service_id', $keep)->forceDelete();

        foreach ($payload['services'] as $service) {
            $billingCycle = $service['billing_cycle'] ?? BillingCycleEnum::YEARLY->value;
            $isRecurring = in_array($service['id'], $recurringServiceIds)
                && $billingCycle !== BillingCycleEnum::ONETIME->value;

            $order->orderServices()->updateOrCreate(
                ['service_id' => $service['id']],
                ['price' => $service['price'], 'is_recurring' => $isRecurring]
            );

            if (! $isRecurring) {
                $order->subscriptions()->where('service_id', $service['id'])->forceDelete();
                continue;
            }

            $subscription = $order->subscriptions()->firstOrNew(['service_id' => $service['id']]);
            $subscription->fill([
                'payment_account_id' => $payload['account_id'] ?? $subscription->payment_account_id,
                'billing_cycle' => $billingCycle,
                'price' => $service['price'],
            ]);
            if (! $subscription->exists) {
                $subscription->status = SubscriptionStatusEnum::PENDING->value;
            }
            $subscription->save();
        }
    }

    protected function syncInvoices(Order $order, array $payload): void
    {
        $invoices = $payload['invoices'] ?? [['amount' => $order->amount]];

        foreach ($invoices as $invoicePayload) {
            $this->storeOrderInvoiceModel($order, $invoicePayload, false);
        }
    }

    public function storeOrderInvoiceModel(Order $order, array $payload, bool $isResource = true)
    {
        $paymentTypeId = $payload['payment_type_id'] ?? $order->payment_type_id;
        $paymentType = PaymentType::find($paymentTypeId);
        $paymentAccount = $order->account_id;

        if ($paymentType && strtolower($paymentType->name) === 'card') {
            $brand = Brand::find($order->brand_id);

            if ($brand && $brand->invoice_limit <= $payload['amount']) {
                throw new \Exception("Amount exceeds brand invoice limit: {$brand->invoice_limit}");
            }

            $paymentAccount = $brand?->activePaymentAccounts()->first()?->id ?? $paymentAccount;

            if (! $paymentAccount) {
                throw new \Exception('No account available for this amount/currency.');
            }
        }

        $invoice = $order->createInvoiceRecord([
            'account_id' => $paymentAccount,
            'payment_type_id' => $paymentTypeId,
            'note' => $payload['description'] ?? $payload['note'] ?? null,
            'amount' => $payload['amount'],
            'usd_amount' => $payload['amount'],
            'expires_at' => $payload['expires_at'] ?? null,
        ]);

        return $isResource ? InvoiceResource::make($invoice) : $invoice;
    }

    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->where('uuid', 'like', "%{$search}%")
                ->orWhere('order_number', 'like', "%{$search}%")
                ->orWhereHas('lead', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        $authenticatedUser = Auth::guard('sanctum')->user();

        if ($authenticatedUser instanceof \App\Models\Customer) {
            $query->where('customer_id', $authenticatedUser->id);
        }

        if (DashboardDrilldown::active()) {
            DashboardDrilldown::orders($query);
        }

        return $query;
    }
}
