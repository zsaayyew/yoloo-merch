<?php

namespace App\Http\Requests\Admin;

use App\Models\PaymentMethodConfiguration;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PRD-05 FIN - Validasi pengaturan QRIS (FIN-FR-020).
 * Hanya Owner (lewat PaymentMethodConfigurationPolicy); Admin mendapat 403.
 */
class UpdateQrisSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('update', PaymentMethodConfiguration::qris());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    public function rules(): array
    {
        return [
            'is_active' => ['boolean'],
            'label' => ['required', 'string', 'max:50'],
            'account_name' => ['nullable', 'string', 'max:100'],
            'account_identifier' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'qr_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $hasExisting = PaymentMethodConfiguration::qris()->qr_image_path !== null;
            $willHaveImage = $this->hasFile('qr_image') || ($hasExisting && ! $this->boolean('remove_image'));

            if ($this->boolean('is_active') && ! $willHaveImage) {
                $validator->errors()->add('qr_image', 'Unggah gambar QRIS sebelum mengaktifkan pembayaran QRIS.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'label' => 'nama tampilan',
            'account_name' => 'nama merchant',
            'account_identifier' => 'NMID / nomor rekening',
            'instructions' => 'petunjuk pembayaran',
            'qr_image' => 'gambar QRIS',
        ];
    }

    public function messages(): array
    {
        return [
            'label.required' => 'Nama tampilan wajib diisi.',
            'qr_image.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
            'qr_image.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'qr_image.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
