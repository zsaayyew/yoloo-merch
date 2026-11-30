<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\StorePaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Finance\FinanceRuleException;
use App\Services\Finance\PaymentLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/** PRD-05 FIN - Catat pembayaran QRIS (FIN-FR-008). Aturan ada di PaymentService. */
class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Order $order, PaymentLedgerService $ledger): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $order, $ledger): void {
                $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
                if ($locked->items()->where(fn ($query) => $query->whereNull('price_status')
                    ->orWhere('price_status', '!=', \App\Models\OrderItem::PRICE_FINAL))->exists()) {
                    throw new FinanceRuleException('Tetapkan harga final seluruh item sebelum mencatat pembayaran.');
                }
                $summary = $ledger->summarizeOrder($locked);
                $ledger->assertPaymentAllowed(
                    (int) $request->validated('amount'),
                    (int) $locked->total,
                    $summary['net_payment'],
                    $locked->status === OrderStatus::Cancelled,
                );

                Payment::create([
                    'order_id' => $locked->id,
                    'paid_at' => $request->validated('paid_at'),
                    'amount' => (int) $request->validated('amount'),
                    'method_code' => 'qris',
                    'reference' => $request->validated('reference'),
                    'notes' => $request->validated('notes'),
                    'status' => 'valid',
                    'recorded_by_user_id' => $request->user()->id,
                ]);

                $ledger->syncOrderStatus($locked);
            });
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Pembayaran QRIS tersimpan dan status pembayaran diperbarui.');
    }
}
