<?php

namespace App\Http\Requests\Admin\Sales;

use Illuminate\Foundation\Http\FormRequest;

/** PRD-05 FIN | FIN-FR-016 - Pembatalan transaksi (Owner). Alasan wajib. */
class CancelOrderRequest extends FormRequest
{
    protected $errorBag = 'cancel';

    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:2000']];
    }
}
