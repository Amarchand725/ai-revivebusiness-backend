<?php

namespace App\Http\Requests;

use App\Enum\SubscriptionStatusEnum;
use App\Models\Card;
use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class SubscriptionRequest extends FormRequest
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
            'order_id' => ['nullable', 'exists:orders,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'card_id' => ['nullable', 'exists:cards,id'],

            'gateway_subscription_id' => ['nullable', 'string', 'max:255'],

            'status' => ['nullable', new Enum(SubscriptionStatusEnum::class)],

            'price' => ['nullable', 'numeric', 'min:0'],

            'start_date' => ['nullable', 'date'],
            'next_billing_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:next_billing_date'],

            'extra' => ['nullable', 'array'],
            'gateway_response' => ['nullable', 'array'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('order_id')) {
            $this->merge([
                'order_id' => Order::where('uuid', $this->input('order_id'))->value('id')
            ]);
        }

        if ($this->has('service_id')) {
            $this->merge([
                'service_id' => Service::where('uuid', $this->input('service_id'))->value('id')
            ]);
        }

        if ($this->has('account_id')) {
            $this->merge([
                'account_id' => PaymentAccount::where('uuid', $this->input('account_id'))->value('id')
            ]);
        }

        if ($this->has('card_id')) {
            $this->merge([
                'card_id' => Card::where('uuid', $this->input('card_id'))->value('id')
            ]);
        }
    }
}
