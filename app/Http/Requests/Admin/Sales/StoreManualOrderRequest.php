<?php

namespace App\Http\Requests\Admin\Sales;

use App\Enums\OrderChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PRD-05 FIN | FIN-FR-005 - Buat transaksi manual.
 * Total TIDAK dikirim dari form: dihitung ulang TransactionCalculator di server (FIN-BR-003).
 * Aturan bisnis lain (pelanggan aktif, kanal bukan website, diskon, DP) ada di ManualTransactionService.
 */
class StoreManualOrderRequest extends FormRequest
{
    /** Akses dijaga Gate di controller. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'channel' => ['required', Rule::enum(OrderChannel::class)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'additional_fee' => ['nullable', 'integer', 'min:0'],
            'agreed_dp_amount' => ['nullable', 'integer', 'min:1'],
            'payment_terms_note' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pilih pelanggan.',
            'customer_id.exists' => 'Pelanggan tidak ditemukan.',
            'channel.required' => 'Pilih kanal transaksi.',
            'channel.enum' => 'Kanal transaksi tidak dikenal.',
            'items.required' => 'Tambahkan minimal satu item.',
            'items.min' => 'Tambahkan minimal satu item.',
            'items.*.name.required' => 'Nama item wajib diisi.',
            'items.*.name.max' => 'Nama item maksimal 255 karakter.',
            'items.*.quantity.required' => 'Kuantitas item wajib diisi.',
            'items.*.quantity.integer' => 'Kuantitas item harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Kuantitas item minimal 1.',
            'items.*.unit_price.required' => 'Harga satuan item wajib diisi.',
            'items.*.unit_price.integer' => 'Harga satuan item harus berupa angka Rupiah bulat.',
            'items.*.unit_price.min' => 'Harga satuan item tidak boleh negatif.',
            'items.*.description.max' => 'Deskripsi item maksimal 1000 karakter.',
            'discount.integer' => 'Diskon harus berupa angka Rupiah bulat.',
            'discount.min' => 'Diskon tidak boleh negatif.',
            'additional_fee.integer' => 'Biaya tambahan harus berupa angka Rupiah bulat.',
            'additional_fee.min' => 'Biaya tambahan tidak boleh negatif.',
            'agreed_dp_amount.integer' => 'DP harus berupa angka Rupiah bulat.',
            'agreed_dp_amount.min' => 'DP harus lebih dari nol.',
            'payment_terms_note.max' => 'Catatan pembayaran maksimal 500 karakter.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
