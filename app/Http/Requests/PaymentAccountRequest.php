<?php

namespace App\Http\Requests;

use App\Models\PaymentGateway;
use App\Models\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentAccountRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', Rule::unique('payment_accounts')->ignore($this->route('paymentAccount'))],
            'payment_type_id' => ['required', 'integer', 'exists:payment_types,id'],
            'payment_gateway_id' => ['required', 'integer', 'exists:payment_gateways,id'],
            'descriptor' => ['nullable', 'string', 'max:255'],
            'daily_limit' => ['nullable', 'numeric', 'min:0'],
            'monthly_limit' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
            'max_allowed' => ['nullable', 'integer', 'min:0'],
        ];
    }

     public function prepareForValidation()
    {
        if ($this->filled('payment_type_id')) {
            $this->merge([
                'payment_type_id' => PaymentType::where('uuid', $this->input('payment_type_id'))->value('id')
            ]);
        }

        if ($this->filled('payment_gateway_id')) {
            $this->merge([
                'payment_gateway_id' => PaymentGateway::where('uuid', $this->input('payment_gateway_id'))->value('id')
            ]);
        }
    }
}
