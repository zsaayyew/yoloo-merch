<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Enums\OrderChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sales\StoreManualOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Services\Finance\FinanceRuleException;
use App\Services\Sales\ManualTransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * PRD-05 FIN | PAGE-FIN-003 - Form transaksi manual (FIN-FR-005).
 * Aturan bisnis dan perhitungan ada di ManualTransactionService dan TransactionCalculator.
 */
class ManualOrderController extends Controller
{
    public function create(Request $request): View
    {
        Gate::authorize('create', Order::class);

        return view('admin.orders.form', [
            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'whatsapp_number']),
            // Transaksi manual hanya untuk kanal di luar website.
            'channels' => collect(OrderChannel::cases())
                ->reject(fn (OrderChannel $channel) => $channel === OrderChannel::Website)
                ->mapWithKeys(fn (OrderChannel $channel) => [$channel->value => $channel->label()])
                ->all(),
            'selectedCustomerId' => $request->query('customer_id'),
            'initialItems' => old('items', [['name' => '', 'quantity' => 1, 'unit_price' => 0, 'description' => '']]),
        ]);
    }

    public function store(StoreManualOrderRequest $request, ManualTransactionService $service): RedirectResponse
    {
        Gate::authorize('create', Order::class);

        $data = $request->validated();
        $customer = Customer::findOrFail((int) $data['customer_id']);

        try {
            $order = $service->create(
                $customer,
                array_values($data['items']),
                discount: (int) ($data['discount'] ?? 0),
                additionalFee: (int) ($data['additional_fee'] ?? 0),
                channel: OrderChannel::from($data['channel']),
                notes: $data['notes'] ?? null,
                agreedDpAmount: isset($data['agreed_dp_amount']) ? (int) $data['agreed_dp_amount'] : null,
                paymentTermsNote: $data['payment_terms_note'] ?? null,
                actor: $request->user(),
            );
        } catch (FinanceRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Transaksi manual '.$order->code.' berhasil dibuat.');
    }
}
