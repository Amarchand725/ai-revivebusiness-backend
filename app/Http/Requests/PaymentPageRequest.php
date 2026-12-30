<?php

namespace App\Http\Requests;

use App\Rules\NotExpiredInvoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentPageRequest extends FormRequest
{

    /**
     * Force response json type when validation fails
     * @var bool
     */

    protected $forceJsonResponse = true;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'token' => ['required','exists:invoices,uuid', new NotExpiredInvoice($this->token)],
        ];
    }
}
