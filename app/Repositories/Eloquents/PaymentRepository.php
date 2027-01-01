<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\PaymentResource;
use App\Enum\PaymentStatusEnum;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryContract;
use App\Services\PaymentReconciliationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentRepository extends BaseRepository implements PaymentRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Payment $model)
    {
        parent::__construct($model, PaymentResource::class);
    }

    public function updateStatus(Model $model, array $payload, bool $isResource = true)
    {
        DB::transaction(function () use ($model, $payload) {
            $model->toFill($payload);
            $model->save();
            $model->load(['allocations.invoice', 'invoice']);

            $invoices = $model->allocations->pluck('invoice')->filter();
            if ($model->invoice && ! $invoices->contains('id', $model->invoice->id)) {
                $invoices->push($model->invoice);
            }

            $reconciliation = app(PaymentReconciliationService::class);
            if ($model->invoice && $model->status === PaymentStatusEnum::PAID->value && $model->allocations->isEmpty()) {
                $reconciliation->allocate($model, $model->invoice, min((float) $model->amount, (float) $model->invoice->amount));
                $invoices->push($model->invoice);
            }

            $invoices->unique('id')->each(fn ($invoice) => $reconciliation->reconcileInvoice($invoice));
        });

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Payment model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('transaction_time', 'like', "%{$search}%")
                    ->orWhere('amount', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('paymentType', function ($modelQuery) use ($search) {
                        $modelQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('paymentGateway', function ($modelQuery) use ($search) {
                        $modelQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('invoice', function ($modelQuery) use ($search) {
                        $modelQuery->where('custom_invoice_id', 'like', "%{$search}%");
                    })
                    ->orWhereHas('invoice.order.lead', function ($modelQuery) use ($search) {
                            $modelQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%");
                    });
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}