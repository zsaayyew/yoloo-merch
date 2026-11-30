<?php

namespace App\Http\Requests\Admin\Content;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\GalleryItem;

class GalleryItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'gallery_category_id' => ['required', 'integer', Rule::exists('gallery_categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('gallery_items', 'slug')->ignore($this->route('gallery'))],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'photos' => ['nullable', 'array', 'max:20'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo_alt' => ['nullable', 'array'],
            'photo_alt.*' => ['nullable', 'string', 'max:180'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
        ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            $item = $this->route('gallery');
            $removeIds = array_map('intval', (array) $this->input('remove_photos', []));
            $currentCount = $item instanceof GalleryItem
                ? $item->photos()->when($removeIds !== [], fn ($query) => $query->whereNotIn('id', $removeIds))->count()
                : 0;
            $newCount = count($this->file('photos', []));
            $total = $currentCount + $newCount;

            if ($total > 20) {
                $validator->errors()->add('photos', 'Satu karya galeri dapat memiliki maksimal 20 foto.');
            }

            if ($this->input('status') === 'published' && $total === 0) {
                $validator->errors()->add('photos', 'Tambahkan minimal satu foto sebelum menerbitkan karya.');
            }
        }];
    }
}
