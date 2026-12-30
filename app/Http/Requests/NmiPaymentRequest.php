<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NmiPaymentRequest extends FormRequest
{
    /**
     * Public payment endpoint — the customer pays via the invoice link.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Accepts either a Collect.js payment token (preferred — raw card never
     * touches our server) or raw card fields as a fallback.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $usingToken = $this->filled('payment_token');

        return [
            'payment_token' => ['required_without:card_number', 'string'],

            'card_number' => [$usingToken ? 'nullable' : 'required', 'string'],
            'exp_month' => [$usingToken ? 'nullable' : 'required', 'string', 'size:2'],
            'exp_year' => [$usingToken ? 'nullable' : 'required', 'string', 'size:4'],
            'cvv' => [$usingToken ? 'nullable' : 'required', 'string', 'min:3', 'max:4'],

            'cardholder_name' => ['required', 'string'],
            'cc_type' => ['nullable', 'string'],
            'last4' => ['nullable', 'string', 'size:4'],

            'billing' => ['sometimes', 'array'],
            'billing.address' => ['sometimes', 'string'],
            'billing.city' => ['sometimes', 'string'],
            'billing.state' => ['sometimes', 'string'],
            'billing.zip' => ['sometimes', 'string'],
            'billing.country' => ['sometimes', 'string'],
            'billing.email' => ['sometimes', 'email'],
            'billing.phone' => ['sometimes', 'string'],
        ];
    }

    /**
     * Card data ready for the gateway service (token or raw).
     */
    public function cardData(): array
    {
        if ($this->filled('payment_token')) {
            return ['payment_token' => $this->input('payment_token')];
        }

        return [
            'number' => str_replace(' ', '', $this->input('card_number')),
            'exp_month' => $this->input('exp_month'),
            'exp_year' => $this->input('exp_year'),
            'cvv' => $this->input('cvv'),
        ];
    }

    public function billingData(): array
    {
        $name = trim($this->input('cardholder_name', ''));
        $parts = explode(' ', $name, 2);

        return array_merge([
            'first_name' => $parts[0] ?? '',
            'last_name' => $parts[1] ?? '',
        ], $this->input('billing', []));
    }
}
