<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;

/** PRD-05 FIN | FIN-FR-009 - Void pembayaran (Owner). Alasan wajib. */
class VoidPaymentRequest extends FormRequest
{
    protected $errorBag = 'void';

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
