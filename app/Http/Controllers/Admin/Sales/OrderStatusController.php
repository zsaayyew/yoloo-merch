<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sales\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\Finance\FinanceRuleException;
use App\Services\Sales\StatusTransitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** PRD-05 FIN - Ubah status pengerjaan order (FIN-FR-010). Aturan ada di StatusTransitionService. */
class OrderStatusController extends Controller
{
    public function update(UpdateOrderStatusRequest $request, Order $order, StatusTransitionService $transitions): RedirectResponse
    {
        Gate::authorize('update', $order);
        $target = OrderStatus::from($request->validated('status'));

        try {
            $transitions->changeOrderStatus($order, $target, $request->user(), $request->validated('note'));
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Status order diubah menjadi "'.$target->label().'".');
    }
}
