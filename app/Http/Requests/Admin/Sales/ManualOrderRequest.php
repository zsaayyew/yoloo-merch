<?php

namespace App\Http\Requests\Admin\Sales;

use App\Enums\OrderChannel;
use App\Models\Customer;
use App\Models\Order;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ManualOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'owner') ?? false;
    }

    public function rules(): array
    {
        $order = $this->route('order');
        $currentCustomerId = $order instanceof Order ? $order->customer_id : null;
        $existingProductIds = $order instanceof Order
            ? $order->items()->whereNotNull('product_id')->pluck('product_id')->map(fn ($id) => (int) $id)->all()
            : [];

        return [
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where(function ($query) use ($currentCustomerId): void {
                $query->where('is_active', true);
                if ($currentCustomerId !== null) $query->orWhere('id', $currentCustomerId);
            })],
            'customer_name_snapshot' => ['required', 'string', 'max:100'],
            'whatsapp_number' => ['nullable', 'required_without:customer_id', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:180'],
            'channel' => ['required', Rule::in([OrderChannel::Whatsapp->value, OrderChannel::Instagram->value, OrderChannel::WalkIn->value])],
            'ordered_at' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.order_item_id' => ['nullable', 'integer'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where(function ($query) use ($existingProductIds): void {
                $query->where('status', 'active');
                if ($existingProductIds !== []) $query->orWhereIn('id', $existingProductIds);
            })],
            'items.*.name' => ['nullable', 'string', 'max:180'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'discount' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'additional_fee' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'agreed_dp_amount' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'payment_terms_note' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('customer_id')) {
                $rawPhone = (string) $this->input('whatsapp_number', '');
                $normalized = PhoneNumber::normalize($rawPhone);
                if (! PhoneNumber::isValid($normalized)) {
                    $validator->errors()->add('whatsapp_number', 'Masukkan nomor WhatsApp yang valid.');
                } elseif (Customer::where('whatsapp_number', $normalized)->exists()) {
                    $validator->errors()->add('customer_id', 'Nomor WhatsApp ini sudah terdaftar. Pilih pelanggan tersebut dari daftar.');
                }
            }

            $seenItemIds = [];
            foreach ((array) $this->input('items', []) as $index => $item) {
                if (blank($item['product_id'] ?? null) && blank($item['name'] ?? null)) {
                    $validator->errors()->add("items.$index.name", 'Isi nama barang atau pilih produk katalog.');
                }

                if (filled($item['order_item_id'] ?? null)) {
                    $itemId = (string) $item['order_item_id'];
                    if (isset($seenItemIds[$itemId])) {
                        $validator->errors()->add("items.$index.order_item_id", 'Satu item tidak boleh dimasukkan lebih dari sekali.');
                    }
                    $seenItemIds[$itemId] = true;

                    $order = $this->route('order');
                    if (! $order instanceof Order || ! $order->items()->whereKey($item['order_item_id'])->exists()) {
                        $validator->errors()->add("items.$index.order_item_id", 'Item tidak termasuk dalam transaksi ini. Muat ulang halaman sebelum menyimpan.');
                    }
                }
            }
        });
    }
}
