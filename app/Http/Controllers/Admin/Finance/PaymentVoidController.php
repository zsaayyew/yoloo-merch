<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\VoidPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\FinanceRuleException;
use App\Services\Finance\PaymentLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/** PRD-05 FIN - Void pembayaran, Owner saja (FIN-FR-009). Bukan refund. */
class PaymentVoidController extends Controller
{
    public function update(VoidPaymentRequest $request, Payment $payment, PaymentLedgerService $ledger, AuditLogger $audit): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $payment, $ledger, $audit): void {
                // Lock the parent first, matching payment creation and avoiding lock-order cycles.
                $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
                $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

                if ($lockedPayment->status !== 'valid') {
                    throw new FinanceRuleException('Hanya pembayaran berstatus Valid yang dapat di-void.');
                }

                if ($lockedPayment->refunds()->where('status', 'completed')->exists()) {
                    throw new FinanceRuleException('Pembayaran ini sudah memiliki refund selesai dan tidak dapat di-void.');
                }

                $lockedPayment->update([
                    'status' => 'void',
                    'void_reason' => trim($request->validated('reason')),
                    'voided_by_user_id' => $request->user()->id,
                    'voided_at' => now(),
                ]);

                $ledger->syncOrderStatus($order);
                $audit->log('payment.void', $lockedPayment, $lockedPayment->void_reason, [
                    'status' => ['old' => 'valid', 'new' => 'void'],
                ]);
            });
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Catatan pembayaran di-void; histori tetap tersimpan.');
    }
}
