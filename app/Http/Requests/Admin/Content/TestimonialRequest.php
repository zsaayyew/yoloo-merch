<?php

namespace App\Http\Requests\Admin\Content;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TestimonialRequest extends FormRequest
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
            'display_name' => ['required', 'string', 'max:120'],
            'ordered_product' => ['nullable', 'string', 'max:160'],
            'review_text' => ['required', 'string', 'max:3000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo_alt' => ['nullable', 'string', 'max:200'],
            'remove_photo' => ['sometimes', 'boolean'],
            'consent_reference' => ['nullable', 'string', 'max:255'],
            'consent_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($this->input('status') === 'published' && (! $this->filled('consent_reference') || ! $this->filled('consent_date'))) {
                $validator->errors()->add('consent_reference', 'Catat bukti dan tanggal izin publikasi sebelum menerbitkan ulasan.');
            }
        }];
    }
}
