<?php

namespace App\Http\Requests;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class BusinessFormRequest extends FormRequest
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
            'service_id' => ['required', 'exists:services,id'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'client_email' => ['nullable', 'email', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:50'],
            'client_ssn' => ['nullable', 'string', 'max:50'],
            'client_physical_address' => ['nullable', 'string', 'max:500'],

            'llc_name' => ['nullable', 'string', 'max:255'],
            'nature_of_job' => ['nullable', 'string', 'max:255'],

            'full_name' => ['nullable', 'string', 'max:255'],
            'personal_phone_number' => ['nullable', 'string', 'max:50'],
            'personal_email' => ['nullable', 'email', 'max:255'],

            'date_of_birth' => ['nullable', 'date'],

            'personal_ssn_number' => ['nullable', 'string', 'max:50'],
            'residential_address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function prepareForValidation()
    {   
        if ($this->has('service_id')) {
            $this->merge([
                'service_id' => Service::where('uuid', $this->input('service_id'))->value('id')
            ]);
        }
    }
}