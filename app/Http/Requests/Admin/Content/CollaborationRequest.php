<?php

namespace App\Http\Requests\Admin\Content;

use App\Models\Collaboration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollaborationRequest extends FormRequest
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
        $collaboration = $this->route('collaboration');
        $existingImageIndexes = $collaboration instanceof Collaboration
            ? array_keys($collaboration->result_images ?? [])
            : [];

        return [
            'organization_name' => ['required', 'string', 'max:180'],
            'merchandise_type' => ['nullable', 'string', 'max:180'],
            'short_description' => ['nullable', 'string', 'max:3000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'result_images' => ['nullable', 'array', 'max:12'],
            'result_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_result_images' => ['nullable', 'array'],
            'remove_result_images.*' => ['integer', Rule::in($existingImageIndexes)],
            'remove_logo' => ['sometimes', 'boolean'],
            'permission_reference' => ['nullable', 'string', 'max:255'],
            'permission_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            if ($this->input('status') === 'published' && (! $this->filled('permission_reference') || ! $this->filled('permission_date'))) {
                $validator->errors()->add('permission_reference', 'Catat bukti dan tanggal izin sebelum memublikasikan kolaborasi.');
            }

            $collaboration = $this->route('collaboration');
            $oldCount = $collaboration instanceof Collaboration ? count($collaboration->result_images ?? []) : 0;
            $removedCount = count(array_unique((array) $this->input('remove_result_images', [])));
            $newCount = count($this->file('result_images', []));
            if ($oldCount - $removedCount + $newCount > 12) {
                $validator->errors()->add('result_images', 'Maksimal 12 foto hasil untuk satu kolaborasi. Hapus foto lama sebelum menambah yang baru.');
            }
        }];
    }
}
