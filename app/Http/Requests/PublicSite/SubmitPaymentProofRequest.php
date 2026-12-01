<?php

namespace App\Http\Requests\PublicSite;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'proof' => [
                'required',
                'file',
                'mimetypes:image/jpeg,image/png,application/pdf',
                'mimes:jpg,jpeg,png,pdf',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'proof.required' => 'Pilih bukti pembayaran terlebih dahulu.',
            'proof.file' => 'Bukti pembayaran harus berupa file yang dapat dibaca.',
            'proof.mimetypes' => 'Bukti pembayaran harus berupa JPG, PNG, atau PDF yang valid.',
            'proof.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 10 MB.',
        ];
    }
}
