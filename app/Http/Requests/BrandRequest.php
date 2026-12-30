<?php

namespace App\Http\Requests;

use App\Models\BrandCategory;
use App\Models\PaymentAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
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
        $brand = $this->route('brand');

        return [
            'payment_account_id' => ['required', 'exists:payment_accounts,id'],
            'brand_category_id' => ['required', 'exists:brand_categories,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('brands', 'name')->ignore($brand?->id ?? null)
            ],
            'type' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'invoice_limit' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ];
    }

    public function prepareForValidation()
    {

        if ($this->filled('payment_account_id')) {
            $this->merge([
                'payment_account_id' => PaymentAccount::where('uuid', $this->input('payment_account_id'))->value('id')
            ]);
        }
        if ($this->filled('brand_category_id')) {
            $this->merge([
                'brand_category_id' => BrandCategory::where('uuid', $this->input('brand_category_id'))->value('id')
            ]);
        }
    }
}
