<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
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
            'invoice_id'        => ['required', 'exists:invoices,id'],
            'gateway_id'        => ['required', 'exists:payment_gateways,id'],
            'transaction_id'    => ['nullable', 'string', 'max:255'],
            'status'    => ['required', 'string', Rule::enum(\App\Enum\PaymentStatusEnum::class)],
            'type'        => ['required', 'string', Rule::enum(\App\Enum\TransactionTypeEnum::class)],
            'document_type'              => ['required', 'string', 'in:invoice,receipt,quote'],
            'note'        => ['required', 'string'],
            'response'          => ['nullable', 'string'],
            'client_ip'         => ['nullable', 'string'],
            'cc_type'           => ['nullable', 'string'],
            'amount'           => ['nullable', 'decimal:0,2', 'min:0'],
            'usd_amount'           => ['nullable', 'decimal:0,2', 'min:0'],
        ];
    }
}