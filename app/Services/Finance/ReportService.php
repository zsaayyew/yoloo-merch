<?php

namespace App\Services\Finance;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public function __construct(private readonly PaymentLedgerService $ledger) {}

    public function build(string $from, string $to, ?int $expenseCategoryId = null, ?string $channel = null): array
    {
        $salesQuery = Order::query()->with('customer')->where('status', '!=', 'cancelled')
            ->whereDate('ordered_at', '>=', $from)->whereDate('ordered_at', '<=', $to)
            ->when($channel, fn (Builder $query) => $query->where('channel', $channel));
        $ordersForBalance = (clone $salesQuery)->withSum(['payments as valid_payment_total' => fn (Builder $query) => $query->where('status', 'valid')], 'amount')
            ->withSum(['refunds as completed_refund_total' => fn (Builder $query) => $query->where('status', 'completed')], 'amount')
            ->get(['id', 'total']);
        $remaining = $ordersForBalance->sum(fn (Order $order) => $this->ledger->summarize(
            (int) $order->total,
            (int) $order->valid_payment_total,
            (int) $order->completed_refund_total,
        )['remaining']);

        $paymentsQuery = Payment::query()->with('order.customer')->where('status', 'valid')
            ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)
            ->when($channel, fn (Builder $query) => $query->whereHas('order', fn (Builder $order) => $order->where('channel', $channel)));
        $refundsQuery = Refund::query()->with(['payment', 'order.customer'])->where('status', 'completed')
            ->whereDate('refunded_at', '>=', $from)->whereDate('refunded_at', '<=', $to)
            ->when($channel, fn (Builder $query) => $query->whereHas('order', fn (Builder $order) => $order->where('channel', $channel)));
        $expensesQuery = Expense::query()->with('category')->whereNull('archived_at')
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)
            ->when($expenseCategoryId, fn (Builder $query) => $query->where('expense_category_id', $expenseCategoryId));

        $salesTotal = (int) (clone $salesQuery)->sum('total');
        $validPaymentTotal = (int) (clone $paymentsQuery)->sum('amount');
        $completedRefundTotal = (int) (clone $refundsQuery)->sum('amount');
        $materialTotal = (int) (clone $expensesQuery)->where('kind', 'material')->sum('total_amount');
        $operationalTotal = (int) (clone $expensesQuery)->where('kind', 'operational')->sum('total_amount');
        $expenseTotal = $materialTotal + $operationalTotal;

        return [
            'totals' => [
                'sales' => $salesTotal,
                'valid_payments' => $validPaymentTotal,
                'completed_refunds' => $completedRefundTotal,
                'net_payments' => $validPaymentTotal - $completedRefundTotal,
                'remaining' => (int) $remaining,
                'materials' => $materialTotal,
                'operational' => $operationalTotal,
                'expenses' => $expenseTotal,
                'simple_cash_difference' => $validPaymentTotal - $completedRefundTotal - $expenseTotal,
            ],
            'sales' => (clone $salesQuery)->orderByDesc('ordered_at')->paginate(15, ['*'], 'sales_page')->withQueryString(),
            'payments' => (clone $paymentsQuery)->orderByDesc('paid_at')->paginate(15, ['*'], 'payments_page')->withQueryString(),
            'refunds' => (clone $refundsQuery)->orderByDesc('refunded_at')->paginate(15, ['*'], 'refunds_page')->withQueryString(),
            'materials' => (clone $expensesQuery)->where('kind', 'material')->orderByDesc('expense_date')->paginate(15, ['*'], 'materials_page')->withQueryString(),
            'operational' => (clone $expensesQuery)->where('kind', 'operational')->orderByDesc('expense_date')->paginate(15, ['*'], 'operational_page')->withQueryString(),
        ];
    }
}
