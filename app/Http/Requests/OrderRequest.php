<?php

namespace App\Http\Requests;

use App\Enum\BillingCycleEnum;
use App\Enum\SaleTypeEnum;
use App\Models\Currency;
use App\Models\Lead;
use App\Models\PaymentAccount;
use App\Models\PaymentType;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Enum;

class OrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isStore = $this->isMethod('post');

        ($this->toArray());

        return [
            'lead_id' => [$isStore ? 'required' : 'nullable', 'exists:leads,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'currency_id' => ['nullable', 'exists:currencies,id'],
            'account_id' => ['nullable', 'exists:payment_accounts,id'],
            'payment_type_id' => ['nullable', 'exists:payment_types,id'],

            'sale_type' => ['nullable', new Enum(SaleTypeEnum::class)],
            'services' => [$isStore ? 'required' : 'nullable', 'array', 'min:1'],
            'services.*.id' => ['required', 'distinct', 'exists:services,id'],
            'services.*.price' => ['required', 'numeric', 'min:0'],
            'services.*.billing_cycle' => ['nullable', new Enum(BillingCycleEnum::class)],
            'zip' => ['nullable', 'string', 'max:20'],
            'state' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string'],

            // Invoices created together with the order. When omitted, a
            // single invoice for the full order amount is created instead.
            'invoices' => ['nullable', 'array', 'min:1'],
            'invoices.*.amount' => ['required', 'numeric', 'min:0.01'],
            'invoices.*.description' => ['nullable', 'string'],
            'invoices.*.expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function prepareForValidation()
    {
        $isStore = $this->isMethod('post');
        $lead = null;

        // Auto-fill order fields from the lead so the agent only sends lead + services.
        if ($this->filled('lead_id')) {
            $lead = Lead::where('uuid', $this->input('lead_id'))
                ->select('id', 'brand_id', 'company_id', 'address')
                ->first();

            if ($lead) {
                $this->merge([
                    'lead_id' => $lead->id,
                    'brand_id' => $lead->brand_id,
                    'company_id' => $lead->company_id ?? Auth::user()->company_id,
                    'address' => $this->input('address') ?? $lead->address,
                ]);
            }
        }

        if ($this->filled('currency_id')) {
            $this->merge([
                'currency_id' => Currency::where('uuid', $this->input('currency_id'))->value('id'),
            ]);
        } else {
            $this->merge([
                'currency_id' => Currency::where('name', 'USD')->value('id'),
            ]);
        }

        $paymentAccount = null;

        if ($this->filled('account_id')) {
            $paymentAccount = PaymentAccount::where('uuid', $this->input('account_id'))->first();
        } elseif ($isStore && $lead) {
            // No account sent on create: fall back to the lead's brand account.
            // $lead is reused here because lead_id has already been rewritten to
            // the numeric id above, so it can no longer be looked up by uuid.
            $paymentAccount = $lead->brand?->paymentAccounts()->first();
        }

        if ($paymentAccount) {
            $this->merge([
                'account_id' => $paymentAccount->id,
            ]);
        }

        if ($this->filled('payment_type_id')) {
            $this->merge([
                'payment_type_id' => PaymentType::where('uuid', $this->input('payment_type_id'))->value('id'),
            ]);
        } elseif ($paymentAccount) {
            $this->merge([
                'payment_type_id' => $paymentAccount->payment_type_id,
            ]);
        }

        if ($this->has('services')) {
            $services = collect($this->input('services'))->map(function ($service) {
                $resolvedId = Service::where('uuid', $service['id'] ?? null)->value('id');

                if ($resolvedId) {
                    $service['id'] = $resolvedId;
                }

                return $service;
            })->values()->all();

            $this->merge([
                'services' => $services,
            ]);
        }
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (! is_array($this->input('invoices'))) {
                return;
            }

            // Order amount comes from the submitted services, or from the
            // existing order when services aren't part of an update payload.
            if (is_array($this->input('services'))) {
                $orderAmount = collect($this->input('services'))->sum('price');
            } elseif ($order = $this->route('order')) {
                $orderAmount = (float) $order->amount;
            } else {
                return;
            }

            $invoicesAmount = collect($this->input('invoices'))->sum('amount');

            if ($invoicesAmount > $orderAmount) {
                $validator->errors()->add(
                    'invoices',
                    "Sum of invoice amounts exceeds the order's total amount ({$orderAmount})."
                );
            }
        });
    }
}
