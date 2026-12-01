<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\RejectPaymentProofRequest;
use App\Http\Requests\Admin\Finance\VerifyPaymentProofRequest;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Services\Finance\FinanceRuleException;
use App\Services\Finance\PaymentProofService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
    public function download(Order $order, PaymentProof $paymentProof, PaymentProofService $proofs): StreamedResponse
    {
        Gate::authorize('view', $order);
        abort_unless($paymentProof->order_id === $order->getKey(), 404);

        return $proofs->download($paymentProof);
    }

    public function verify(
        VerifyPaymentProofRequest $request,
        Order $order,
        PaymentProof $paymentProof,
        PaymentProofService $proofs,
    ): RedirectResponse {
        Gate::authorize('view', $order);
        abort_unless($paymentProof->order_id === $order->getKey(), 404);

        $data = $request->validated();

        try {
            $proofs->verify(
                $paymentProof,
                (int) $data['amount'],
                $data['payment_date'],
                $data['reference'] ?? null,
                $request->user(),
            );
        } catch (FinanceRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Bukti diverifikasi dan pembayaran dicatat melalui FIN.');
    }

    public function reject(
        RejectPaymentProofRequest $request,
        Order $order,
        PaymentProof $paymentProof,
        PaymentProofService $proofs,
    ): RedirectResponse {
        Gate::authorize('view', $order);
        abort_unless($paymentProof->order_id === $order->getKey(), 404);

        try {
            $proofs->reject($paymentProof, $request->validated('reason'), $request->user());
        } catch (FinanceRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Bukti pembayaran ditolak dan alasan tersimpan.');
    }
}
