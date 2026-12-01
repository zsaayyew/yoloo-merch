<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PRD-05 FIN | FIN-FR-019 - Catat refund (Owner).
 * Aturan "tidak melebihi saldo payment sumber" ada di RefundService.
 */
class StoreRefundRequest extends FormRequest
{
    protected $errorBag = 'refund';

    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'refunded_at' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'method_code' => ['required', 'string', 'max:30'],
            'reference' => ['nullable', 'string', 'max:150'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }
}
