<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'owner') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'expense_date' => ['required', 'date'],
            'kind' => ['required', Rule::in(['material', 'operational'])],
            'expense_category_id' => [
                'required', 'integer',
                Rule::exists('expense_categories', 'id')->where(fn ($query) => $query->where('kind', $this->input('kind'))->where('is_active', true)),
            ],
            'item_name' => ['required', 'string', 'max:180'],
            'quantity' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999'],
            'unit_price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'remove_receipt' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            $quantity = $this->input('quantity');
            $unitPrice = $this->input('unit_price');
            if (! is_numeric($quantity) || ! is_numeric($unitPrice) || (float) $quantity <= 0 || (float) $unitPrice < 0) {
                return;
            }

            $quantityHundredths = (int) round((float) $quantity * 100);
            $maxScaledAmount = 9_007_199_254_740_991 * 100;
            if ($unitPrice > 0 && $quantityHundredths > intdiv($maxScaledAmount, (int) $unitPrice)) {
                $validator->errors()->add('unit_price', 'Total pengeluaran terlalu besar untuk disimpan dengan aman.');
            }
        }];
    }
}
