<?php

namespace App\Http\Requests;

use App\Services\Payments\Gateways;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => bd_phone(is_string($this->phone) ? $this->phone : null)]);
        if ($this->boolean('bill_other') && is_array($this->billing)) {
            $billing = $this->billing;
            $billing['phone'] = bd_phone(is_string($billing['phone'] ?? null) ? $billing['phone'] : null);
            $this->merge(['billing' => $billing]);
        } else {
            $this->merge(['billing' => null]);
        }
    }

    public function rules(): array
    {
        $districts = array_keys(config('locations'));

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'min:3', 'max:250'],
            'district' => ['required', Rule::in($districts)],
            'thana' => ['nullable', Rule::in(config('locations')[is_string($this->district) ? $this->district : ''] ?? [])],
            'notes' => ['nullable', 'string', 'max:90'],
            'payment_method' => ['required', Rule::in($this->methods())],
            'advance_percent' => ['exclude_if:payment_method,cod', 'required', Rule::in(['50', '75', '100'])],
            'billing' => ['nullable', 'array:name,phone,address,district'],
            'billing.name' => ['required_with:billing', 'string', 'max:100'],
            'billing.phone' => ['required_with:billing', 'string'],
            'billing.address' => ['required_with:billing', 'string', 'max:250'],
            'billing.district' => ['required_with:billing', Rule::in($districts)],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'integer', 'between:0,1000000'],
            'agree' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Please write your full name'),
            'phone.required' => __('Please write a valid mobile number, like 017XXXXXXXX'),
            'address.required' => __('Please write shipping address'),
            'address.min' => __('Please write shipping address'),
            'district.required' => __('Please select your district'),
            'payment_method.in' => __('This payment method is not available now. Please choose another.'),
            'advance_percent.required' => __('Please choose a payment plan'),
            'billing.name.required_with' => __('Please write the billing name'),
            'billing.phone.required_with' => __('Please write a valid billing mobile number'),
            'billing.address.required_with' => __('Please write the billing address'),
            'billing.district.required_with' => __('Please select the billing district'),
            'agree.accepted' => __('Please agree to the terms and conditions'),
        ];
    }

    /** Payment methods that can really take an order now. */
    private function methods(): array
    {
        return array_column(array_filter(Gateways::options(), fn ($option) => $option['on']), 'key');
    }
}
