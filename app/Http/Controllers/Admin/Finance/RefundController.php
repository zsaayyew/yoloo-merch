<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\StoreRefundRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\FinanceRuleException;
use App\Services\Finance\PaymentLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/** PRD-05 FIN - Catat refund manual, Owner saja (FIN-FR-019). Aturan ada di RefundService. */
class RefundController extends Controller
{
    public function store(StoreRefundRequest $request, Payment $payment, PaymentLedgerService $ledger, AuditLogger $audit): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $payment, $ledger, $audit): void {
                // Lock the parent first, matching payment creation and avoiding lock-order cycles.
                $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
                $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
                $alreadyRefunded = (int) $lockedPayment->refunds()->where('status', 'completed')->sum('amount');
                $amount = (int) $request->validated('amount');

                $ledger->assertRefundAllowed($amount, $lockedPayment->status === 'valid', (int) $lockedPayment->amount, $alreadyRefunded);

                $refund = Refund::create([
                    'order_id' => $order->id,
                    'payment_id' => $lockedPayment->id,
                    'refunded_at' => $request->validated('refunded_at'),
                    'amount' => $amount,
                    'method_code' => trim($request->validated('method_code')),
                    'reference' => $request->validated('reference'),
                    'reason' => trim($request->validated('reason')),
                    'status' => 'completed',
                    'recorded_by_user_id' => $request->user()->id,
                ]);

                $ledger->syncOrderStatus($order);
                $audit->log('refund.completed', $refund, $refund->reason, [
                    'amount' => ['old' => null, 'new' => $amount],
                    'payment_id' => ['old' => null, 'new' => $lockedPayment->id],
                ]);
            });
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Refund selesai dicatat dan saldo transaksi diperbarui.');
    }
}
