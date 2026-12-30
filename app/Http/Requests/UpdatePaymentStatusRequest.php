<?php

namespace App\Http\Requests;

use App\Enum\PaymentStatusEnum;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in(array_column(PaymentStatusEnum::cases(), 'value')),
            ],

            'transaction_id' => [
                'required',
                'string',
            ],
            
            'transaction_time' => [
                'required',
                'date_format:Y-m-d H:i:s',
            ],

            'note' => [
                'nullable',
                'string',
            ],
        ];   
    }
}