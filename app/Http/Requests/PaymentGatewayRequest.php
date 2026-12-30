<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentGatewayRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('payment_gateways')->ignore($this->route('paymentGateway'))],
            'meta' => ['required', 'array'],
            'meta.secret_api_key' => ['required', 'string'],
            'meta.public_api_key' => ['required', 'string'],
            'meta.webhook_secret' => ['nullable', 'string'],
            'meta.vault_enabled' => ['required', 'boolean'],
        ];
    }
}