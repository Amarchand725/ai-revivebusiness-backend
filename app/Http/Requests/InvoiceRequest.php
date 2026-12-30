<?php

namespace App\Http\Requests;

use App\Enum\InvoiceStatusEnum;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

/**
 * Validates an invoice created against an order (orders/{order}/invoices).
 */
class InvoiceRequest extends FormRequest
{
    /**
     * Resolved order instance, cached so we only hit the DB once
     * regardless of how many times it's needed (prepareForValidation,
     * withValidator, controller, etc).
     */
    protected ?Order $resolvedOrder = null;

    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $invoice = $this->route('invoice');

        return [
            'order_id' => ['required', 'exists:orders,id'],
            'currency_id' => ['nullable', 'exists:currencies,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'account_id' => ['nullable', 'exists:payment_accounts,id'],
            'payment_type_id' => ['nullable', 'exists:payment_types,id'],
            'usd_amount' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function prepareForValidation(): void
    {
        $order = $this->resolveOrder();

        if (! $order) {
            // Leave order_id as-is (likely an invalid uuid) so the
            // 'exists:orders,id' rule fails with a clean message
            // instead of the code below throwing on a null $order.
            return;
        }

        $currency = $this->resolveCurrency($order);
        $account = $this->resolveAccount($order);

        $this->merge([
            'order_id' => $order->id,
            'brand_id' => $this->input('brand_id')
                ? Brand::where('uuid', $this->input('brand_id'))->value('id')
                : $order->brand_id,
            'currency_id' => $currency?->id,
            'company_id' => $this->input('company_id')
                ? Company::where('uuid', $this->input('company_id'))->value('id')
                : $order->company_id,
            'account_id' => $account?->id,
            // payment_type_id: use what's sent in the request; if not sent,
            // fall back to the resolved PaymentAccount's own payment_type_id.
            'payment_type_id' => $this->filled('payment_type_id')
                ? PaymentType::where('uuid', $this->input('payment_type_id'))->value('id')
                : $account?->payment_type_id,
            'usd_amount' => $currency?->name === 'USD' ? $this->input('amount') : null,
        ]);
    }

    /**
     * The new invoice must not push the order's invoiced total past its amount.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $order = $this->resolveOrder();

            if (! $order || ! is_numeric($this->input('amount'))) {
                return;
            }

            $invoice = $this->route('invoice');
            $alreadyInvoiced = $order->invoices()
                ->whereNotIn('status', [
                    InvoiceStatusEnum::CANCELLED->value,
                    InvoiceStatusEnum::VOIDED->value,
                ])
                ->when($invoice instanceof \App\Models\Invoice, fn ($query) => $query->where('id', '!=', $invoice->id))
                ->sum('amount');

            $remaining = round((float) $order->amount - (float) $alreadyInvoiced, 2);

            if ((float) $this->input('amount') > $remaining) {
                $validator->errors()->add(
                    'amount',
                    "Invoice amount exceeds the order's remaining un-invoiced amount ({$remaining})."
                );
            }
        });
    }

    /**
     * Resolve the order for this request exactly once and cache it.
     *
     * The raw 'order_id' input is a uuid at this point (prepareForValidation
     * runs before it gets swapped for the numeric id), so we resolve it here
     * with the 'currency' relation eager-loaded — that lets resolveCurrency()
     * skip an extra query in the common case where no currency_id override
     * is passed in the request.
     */
    protected function resolveOrder(): ?Order
    {
        if ($this->resolvedOrder) {
            return $this->resolvedOrder;
        }

        $routeOrder = $this->route('order');
        $order = $routeOrder instanceof Order
            ? $routeOrder->loadMissing(['currency', 'account'])
            : Order::with(['currency', 'account'])->where('uuid', $this->input('order_id'))->first();

        return $this->resolvedOrder = $order;
    }

    /**
     * Resolve the currency for this invoice.
     *
     * - If the request explicitly passes a currency_id (uuid), look it up.
     * - Otherwise fall back to the order's own currency, using the eager
     *   loaded relation from resolveOrder() to avoid a second query.
     */
    protected function resolveCurrency(Order $order): ?Currency
    {
        if ($this->filled('currency_id')) {
            return Currency::where('uuid', $this->input('currency_id'))->first();
        }

        return $order->currency;
    }

    /**
     * Resolve the payment account for this invoice.
     *
     * - If the request explicitly passes an account_id (uuid), look it up.
     * - Otherwise fall back to the order's own account, using the eager
     *   loaded relation from resolveOrder() to avoid a second query.
     *
     * The resolved PaymentAccount is also the source for the
     * payment_type_id fallback (see prepareForValidation()).
     */
    protected function resolveAccount(Order $order): ?PaymentAccount
    {
        if ($this->filled('account_id')) {
            return PaymentAccount::where('uuid', $this->input('account_id'))->first();
        }

        return $order->account;
    }
}
