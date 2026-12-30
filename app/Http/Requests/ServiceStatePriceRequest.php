<?php

namespace App\Http\Requests;

use App\Models\Currency;
use App\Models\Service;
use App\Models\ServicePlan;
use App\Models\State;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class ServiceStatePriceRequest extends FormRequest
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
            'state_id' => ['required', 'exists:states,id'],
            'service_plan_id' => ['required', 'exists:service_plans,id'],
            'service_id' => ['required', 'exists:services,id'],
            'currency_id' => ['nullable', 'exists:currencies,id'],
            'price' => ['nullable'],
            'government_fee' => ['nullable'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('state_id')) {
            $this->merge([
                'state_id' => State::where('uuid', $this->input('state_id'))->value('id')
            ]);
        }
        if ($this->has('service_id')) {
            $this->merge([
                'service_id' => Service::where('uuid', $this->input('service_id'))->value('id')
            ]);
        }
        if ($this->has('service_plan_id')) {
            $this->merge([
                'service_plan_id' => ServicePlan::where('uuid', $this->input('service_plan_id'))->value('id')
            ]);
        }
        if ($this->has('currency_id')) {
            $this->merge([
                'currency_id' => Currency::where('uuid', $this->input('currency_id'))->value('id')
            ]);
        }
    }
}