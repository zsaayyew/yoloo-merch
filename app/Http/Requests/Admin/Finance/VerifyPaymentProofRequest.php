<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal pembayaran yang terlihat pada bukti wajib diisi.',
            'amount.integer' => 'Nominal pembayaran harus berupa angka Rupiah bulat.',
            'amount.min' => 'Nominal pembayaran harus lebih dari nol.',
            'payment_date.required' => 'Tanggal pembayaran wajib diisi.',
            'payment_date.date_format' => 'Tanggal pembayaran tidak valid.',
            'reference.max' => 'Referensi transaksi maksimal 100 karakter.',
        ];
    }
}
