<?php

namespace App\Http\Requests\Admin;

use App\Enums\ExpenseType;
use App\Models\ExpenseCategory;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PRD-05 FIN - Validasi pengeluaran (FIN-FR-012).
 * Saat ubah, jenis diambil dari data yang tersimpan (tidak bisa diganti).
 */
class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        $existing = $this->route('expense');
        if ($existing) {
            $merge['type'] = $existing->type->value;
        }

        if ($this->has('total_amount')) {
            $merge['total_amount'] = preg_replace('/\D+/', '', (string) $this->input('total_amount'));
        }

        $items = $this->input('items');
        if (is_array($items)) {
            $clean = [];
            foreach ($items as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $row['unit_price'] = preg_replace('/\D+/', '', (string) ($row['unit_price'] ?? ''));
                $row['quantity'] = str_replace(',', '.', trim((string) ($row['quantity'] ?? '')));
                $clean[] = $row;
            }
            $merge['items'] = $clean;
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        $type = $this->input('type');

        return [
            'type' => ['required', Rule::enum(ExpenseType::class)],
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'title' => ['required', 'string', 'max:150'],
            'supplier' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'total_amount' => [Rule::requiredIf($type === ExpenseType::Operating->value), 'nullable', 'integer', 'min:1', 'max:9999999999'],
            'items' => [Rule::requiredIf($type === ExpenseType::MaterialPurchase->value), 'nullable', 'array', 'max:50'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:9999999999'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('type') || $validator->errors()->has('expense_category_id')) {
                return;
            }

            $category = ExpenseCategory::query()->find($this->input('expense_category_id'));

            if (! $category) {
                return;
            }

            if ($category->type->value !== $this->input('type')) {
                $validator->errors()->add('expense_category_id', 'Kategori tidak sesuai dengan jenis pengeluaran.');

                return;
            }

            $currentCategoryId = (int) $this->route('expense')?->expense_category_id;

            if (! $category->is_active && $currentCategoryId !== $category->id) {
                $validator->errors()->add('expense_category_id', 'Kategori ini sudah nonaktif.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'type' => 'jenis pengeluaran',
            'expense_category_id' => 'kategori',
            'expense_date' => 'tanggal',
            'title' => 'judul',
            'supplier' => 'pemasok',
            'notes' => 'catatan',
            'total_amount' => 'nominal',
            'items' => 'rincian bahan',
            'items.*.name' => 'nama bahan',
            'items.*.quantity' => 'jumlah',
            'items.*.unit' => 'satuan',
            'items.*.unit_price' => 'harga satuan',
        ];
    }

    public function messages(): array
    {
        return [
            'expense_date.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'items.required' => 'Tambahkan minimal satu bahan.',
            'total_amount.required' => 'Nominal pengeluaran wajib diisi.',
        ];
    }
}
