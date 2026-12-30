<?php

namespace App\Http\Requests;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Service;
use App\Models\ServiceStatePrice;
use App\Models\Source;
use App\Models\State;
use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BrandLeadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status_id' => ['nullable', 'exists:statuses,id'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'source_id' => ['nullable', 'exists:sources,id'],
            'brand_id' => ['required', 'exists:brands,id'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'dba_name' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => [ 'nullable', 'email'],
            'phone' => [ 'nullable', 'string'],
            'address' => ['nullable', 'string'],
            'description' => [ 'nullable'],

            'city' => [ 'nullable', 'string'],
            'state' => [ 'nullable', 'string'],
            'zip' => [ 'nullable', 'string'],
            // 'plan' => [ 'nullable', 'string'],
            'service_state_price_plan_id' => ['nullable'],
            'activity' => [ 'nullable', 'string'],
            'number_of_owner' => [ 'nullable', 'string'],
            'service_id' => [ 'nullable'],

            'dba' => ['sometimes','array'],
            'dba.phone' => ['nullable', 'string'],
            'dba.address' => ['nullable', 'string', 'max:255'],

            // ---------------- LEGAL ADDRESS ----------------
            'legal_information' => ['sometimes','array'],
            'legal_information.name' => ['nullable', 'string', 'max:255'],
            'legal_information.phone' => ['nullable', 'string', 'max:255'],
            'legal_information.address' => ['nullable', 'string', 'max:255'],
            'legal_information.email' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // An unknown brand must fall through to the `exists:brands,id` rule
        // (422) instead of blowing up here on a null model.
        $brand = Brand::find($this->brand_id);

        $this->merge([
            'status_id' => Status::where('model', 'Lead')->where('name', 'Sales')->value('id') ?? null,
            'company_id' => $brand ? Company::where('id', $brand->company_id)->value('id') : null,
            'country_id' => State::where('name', $this->state)->first()->country_id ?? null,
            'brand_id' => $brand?->id,
            'source_id' => Source::where('name', 'Brand Website')->value('id'),
            'service_state_price_plan_id' => ServiceStatePrice::where('uuid', $this->service_state_price_plan_id)->value('id'),

            'dba' => [
                'phone' => $this->input('phone'),
                'address' => $this->input('address'),
            ],

            'legal_information' => [
                'name' => $this->input('name'),
                'phone' => $this->input('phone'),
                'address' => $this->input('address'),
                'email' => $this->input('email'),
            ],
        ]);
    }
}
