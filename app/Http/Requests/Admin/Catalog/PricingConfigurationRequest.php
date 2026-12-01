<?php

namespace App\Http\Requests\Admin\Catalog;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PricingConfigurationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole(\App\Models\Role::ADMIN, \App\Models\Role::OWNER) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'price_model' => ['required', Rule::in(['fixed', 'starting_from', 'calculator'])],
            'base_price' => ['required', 'integer', 'min:0', 'max:9000000000000000'],
            'effective_date' => ['required', 'date'],
            'minimum_quantity' => ['nullable', 'integer', 'min:1'],
            'maximum_quantity' => ['nullable', 'integer', 'min:1', 'gte:minimum_quantity'],
            'extra_fee' => ['nullable', 'integer', 'min:0', 'max:9000000000000000'],
            'minimum_total' => ['nullable', 'integer', 'min:0', 'max:9000000000000000'],
            'quantity_tiers' => ['nullable', 'json'],
            'option_surcharges' => ['nullable', 'json'],
            'matrix' => ['nullable', 'json'],
        ];
    }
}
