<?php

namespace App\Http\Controllers\PublicSite\Ordering;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSite\SubmitPaymentProofRequest;
use App\Models\Order;
use App\Services\Finance\FinanceRuleException;
use App\Services\Finance\PaymentInstructionService;
use App\Services\Finance\PaymentProofService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentPageController extends Controller
{
    public function show(
        Request $request,
        string $code,
        PaymentInstructionService $instructions,
    ): View|RedirectResponse {
        $order = $this->sessionOrder($request, $code);
        $order->load(['items.attachments', 'paymentProofs.payment', 'paymentProofs.reviewedBy']);
        $latestProof = $order->paymentProofs->sortByDesc('id')->first();

        if ($latestProof?->payment_id !== null) {
            return redirect()->route('orders.success', $order->code);
        }

        $qris = $instructions->activeQris();
        $canUpload = $qris !== null
            && $order->status !== OrderStatus::Cancelled
            && $order->payment_status !== PaymentStatus::Paid
            && ! ($latestProof?->isPending() ?? false);

        return view('public.orders.payment', [
            'order' => $order,
            'qris' => $qris,
            'latestProof' => $latestProof,
            'canUpload' => $canUpload,
        ]);
    }

    public function store(
        SubmitPaymentProofRequest $request,
        string $code,
        PaymentProofService $proofs,
    ): RedirectResponse {
        $order = $this->sessionOrder($request, $code);

        try {
            $proofs->submit($order, $request->file('proof'));
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->withErrors(['proof' => $exception->getMessage()]);
        }

        return redirect()
            ->route('orders.success', $order->code)
            ->with('success', 'Bukti pembayaran diterima, menunggu verifikasi admin.');
    }

    private function sessionOrder(Request $request, string $code): Order
    {
        abort_unless(
            in_array($code, $request->session()->get(CheckoutController::SESSION_ORDER_CODES, []), true),
            404,
        );

        $order = Order::query()->where('code', $code)->firstOrFail();

        abort_unless($order->type === OrderType::Direct, 404);

        return $order;
    }
}
