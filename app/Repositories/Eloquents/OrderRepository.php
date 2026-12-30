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
    /**
     * Default relations to load
     */
    protected array $defaultRelations = ['lead','brand'];

    protected array $showRelations = [
        'orderServices.service', 'subscriptions.service', 'lead',
        'company', 'brand', 'customer', 'currency', 'invoices.company',
    ];

    /**
     * Constructor with property promotion
     */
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

    /**
     * Update an order. Only allowed while the order is unpaid (guarded in the
     * controller). Re-syncs services/subscriptions/invoices when provided.
     */
    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['services', 'invoices', 'status']);

        $servicesChanged = array_key_exists('services', $payload) && is_array($payload['services']);

        // if ($servicesChanged) {
        //     $model->amount = collect($payload['services'])->sum('price');
        // }
        $model->save();

        // Re-sync line items + subscriptions when the services change.
        // Rows for unchanged services are updated in place (kept), not recreated.
        if ($servicesChanged) {
            $this->syncServices($model, $payload);
        }

        // Regenerate invoices when services (amount) or invoices change.
        // Safe because updates are only permitted on unpaid orders.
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
     * Sync the order's line items and subscriptions against the given services.
     * Rows for a service that stays on the order are updated in place (their
     * id/uuid are preserved); services removed from the order are deleted and
     * new ones are created. A pending subscription exists only for recurring
     * services. Card/account attach later, when the invoice is paid.
     */
    protected function syncServices(Order $order, array $payload): void
    {
        $serviceIds = collect($payload['services'])->pluck('id')->all();

        // Only services flagged recurring get a subscription. Without this
        // filter every service on the order was treated as recurring, which
        // created a subscription for one-off services and left the order stuck
        // on "partial" after payment.
        $recurringServiceIds = Service::whereIn('id', $serviceIds)
            ->where('is_recurring', true)
            ->pluck('id')
            ->all();

        // Drop line items / subscriptions for services no longer on the order.
        $keep = $serviceIds ?: [0];
        $order->orderServices()->whereNotIn('service_id', $keep)->forceDelete();
        $order->subscriptions()->whereNotIn('service_id', $keep)->forceDelete();

        foreach ($payload['services'] as $service) {
            $isRecurring = in_array($service['id'], $recurringServiceIds);
            $billingCycle = $service['billing_cycle'] ?? BillingCycleEnum::YEARLY->value;

            // Keep the existing row for the same service_id — update, don't recreate.
            $order->orderServices()->updateOrCreate(
                ['service_id' => $service['id']],
                [
                    'price' => $service['price'],
                    'is_recurring' => $isRecurring,
                ]
            );

            if (! $isRecurring) {
                // No longer recurring: make sure no stale subscription lingers.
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

    /**
     * Create the order's invoices. Defaults to a single invoice for the full
     * order amount when none are given (sum is capped at the order amount in
     * OrderRequest).
     */
    protected function syncInvoices(Order $order, array $payload): void
    {
        // Reached on a services-only update too, where `invoices` is absent —
        // fall back to the documented default of one invoice for the full amount.
        $invoices = $payload['invoices'] ?? [['amount' => $order->amount]];

        foreach ($invoices as $invoicePayload) {
            $this->storeOrderInvoiceModel($order, $invoicePayload, false);
        }
    }

    /**
     * Create an invoice against an order (multiple partial invoices allowed).
     * Amount validation against the order's remaining balance happens in
     * OrderRequest/InvoiceRequest depending on the entry point.
     */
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

            // The brand owns the merchant account its invoices are charged on,
            // so the account comes from there — the order's own account_id is
            // only a fallback for a brand with none linked. The first active
            // account wins; daily/monthly limits are not consulted here.
            $paymentAccount = $brand?->activePaymentAccounts()->first()?->id
                ?? $paymentAccount;

            if (!$paymentAccount) {
                throw new \Exception("No account available for this amount/currency.");
            }
        }

        // author_id + uuid are set automatically by ModelTrait; order_id is set
        // by the relation. Customer pays via the invoice uuid.
        $invoice = $order->createInvoiceRecord([
            'account_id' => $paymentAccount,
            'payment_type_id' => $paymentTypeId,
            'note' => $payload['description'] ?? $payload['note'] ?? null,
            'amount' => $payload['amount'],
            'usd_amount' => $payload['amount'],
            'expires_at' => $payload['expires_at'] ?? null,
        ]);

        return $isResource
            ? InvoiceResource::make($invoice)
            : $invoice;
    }

    /**
     * Get search callback for Order model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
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
