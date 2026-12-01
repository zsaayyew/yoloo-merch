<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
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
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('products', 'slug')->ignore($this->route('product'))],
            'description' => ['nullable', 'string', 'max:10000'],
            'price_model' => ['required', Rule::in(['fixed', 'starting_from', 'calculator', 'quotation'])],
            'status' => ['required', Rule::in(['draft', 'active', 'archived'])],
            'allows_direct_purchase' => ['nullable', 'boolean'],
            'specifications' => ['nullable', 'array'],
            'specifications.*' => ['nullable', 'string', 'max:255'],
            'images' => ['nullable', 'array', 'max:12'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_alt' => ['nullable', 'array'],
            'image_alt.*' => ['nullable', 'string', 'max:200'],
            'primary_image' => ['nullable', 'integer'],
            'option_groups' => ['nullable', 'array', 'max:20'],
            'option_groups.*.name' => ['nullable', 'string', 'max:120'],
            'option_groups.*.required' => ['nullable', 'boolean'],
            'option_groups.*.values' => ['nullable', 'string', 'max:2000'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'primary_existing_image' => ['nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            if ($this->input('status') === 'active'
                && filled($this->input('category_id'))
                && ! Category::query()->whereKey($this->input('category_id'))->where('is_active', true)->exists()) {
                $validator->errors()->add('category_id', 'Produk aktif harus berada dalam kategori aktif.');
            }

            $names = collect((array) $this->input('option_groups', []))
                ->map(fn ($group) => mb_strtolower(trim((string) ($group['name'] ?? ''))))
                ->filter();
            if ($names->duplicates()->isNotEmpty()) {
                $validator->errors()->add('option_groups', 'Nama grup pilihan tidak boleh sama. Gabungkan nilainya dalam satu grup.');
            }
        }];
    }
}
