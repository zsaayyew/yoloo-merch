<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Enums\AttachmentStatus;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sales\ManualOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderAttachment;
use App\Models\OrderRequest;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\FinanceRuleException;
use App\Services\Finance\PaymentLedgerService;
use App\Services\Ordering\OrderCodeGenerator;
use App\Services\Sales\QuotationService;
use App\Services\Sales\RequestConversionService;
use App\Services\Sales\StatusTransitionService;
use App\Services\Sales\TransactionCalculator;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * PRD-05 FIN - Daftar, detail, dan transaksi manual order/request.
 * Perubahan status, penawaran, konversi, dan ledger pembayaran tetap ditangani
 * service/controller FIN khusus agar histori dan aturan transaksi konsisten.
 */
class OrderController extends Controller
{
    private const PER_PAGE = 15;

    public function create(): View
    {
        Gate::authorize('create', Order::class);

        return view('admin.orders.form', [
            'order' => new Order(['ordered_at' => now()]),
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(
        ManualOrderRequest $request,
        TransactionCalculator $calculator,
        OrderCodeGenerator $codes,
        AuditLogger $audit,
    ): RedirectResponse {
        Gate::authorize('create', Order::class);
        $data = $request->validated();

        try {
            $order = DB::transaction(function () use ($request, $data, $calculator, $codes, $audit): Order {
                $customer = $this->resolveManualCustomer($data);
                $totals = $calculator->calculate($data['items'], (int) $data['discount'], (int) $data['additional_fee']);
                $dp = isset($data['agreed_dp_amount']) ? (int) $data['agreed_dp_amount'] : null;
                if ($dp !== null && $dp > $totals['total']) throw new FinanceRuleException('Nominal DP tidak boleh melebihi total transaksi.');

                do { $code = $codes->make('MAN'); } while (Order::where('code', $code)->exists());

                $order = Order::create([
                    'code' => $code, 'customer_id' => $customer->id,
                    'customer_name_snapshot' => trim($data['customer_name_snapshot']), 'type' => OrderType::Manual,
                    'channel' => $data['channel'], 'status' => OrderStatus::AwaitingPayment,
                    'payment_status' => PaymentStatus::Unpaid, 'subtotal' => $totals['subtotal'],
                    'discount' => $totals['discount'], 'additional_fee' => $totals['additional_fee'],
                    'total' => $totals['total'], 'estimated_total' => null, 'agreed_dp_amount' => $dp,
                    'payment_terms_note' => $data['payment_terms_note'] ?? null, 'fulfillment' => 'pickup',
                    'notes' => $data['notes'] ?? null, 'internal_notes' => $data['internal_notes'] ?? null,
                    'created_by_user_id' => $request->user()->id, 'ordered_at' => $data['ordered_at'],
                ]);
                $this->syncOrderItems($order, $data['items'], $totals['items']);
                OrderStatusHistory::create([
                    'order_id' => $order->id, 'previous_status' => null, 'new_status' => OrderStatus::AwaitingPayment,
                    'changed_by_user_id' => $request->user()->id, 'changed_at' => now(), 'note' => 'Transaksi manual dibuat.',
                ]);
                $audit->log('order.manual_created', $order, null, [
                    'total' => ['old' => null, 'new' => $totals['total']],
                    'customer_id' => ['old' => null, 'new' => $customer->id],
                    'channel' => ['old' => null, 'new' => $data['channel']],
                ]);

                return $order;
            });
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->with('error', 'Kode transaksi atau nomor pelanggan sudah digunakan. Periksa data lalu coba kembali.');
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Transaksi manual '.$order->code.' berhasil dibuat.');
    }

    public function edit(Order $order): View
    {
        Gate::authorize('update', $order);
        abort_if(in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Completed], true), 403, 'Order selesai atau dibatalkan tidak dapat diedit.');
        $order->load(['customer', 'items']);
        $existingProductIds = $order->items->pluck('product_id')->filter()->unique()->values();

        return view('admin.orders.form', [
            'order' => $order,
            'customers' => Customer::where('is_active', true)->orWhereKey($order->customer_id)->orderBy('name')->get(),
            'products' => Product::where('status', 'active')->orWhereIn('id', $existingProductIds)->orderBy('name')->get(),
        ]);
    }

    public function update(
        ManualOrderRequest $request,
        Order $order,
        TransactionCalculator $calculator,
        PaymentLedgerService $ledger,
        AuditLogger $audit,
    ): RedirectResponse {
        Gate::authorize('update', $order);
        abort_if(in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Completed], true), 403, 'Order selesai atau dibatalkan tidak dapat diedit.');
        $data = $request->validated();

        try {
            DB::transaction(function () use ($request, $order, $data, $calculator, $ledger, $audit): void {
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (in_array($locked->status, [OrderStatus::Cancelled, OrderStatus::Completed], true)) throw new FinanceRuleException('Order selesai atau dibatalkan tidak dapat diedit.');
                $customer = $this->resolveManualCustomer($data, $locked->customer_id);
                $totals = $calculator->calculate($data['items'], (int) $data['discount'], (int) $data['additional_fee']);
                $currentLedger = $ledger->summarizeOrder($locked);
                $calculator->assertTotalNotBelowNetPayment($totals['total'], $currentLedger['net_payment']);
                $dp = isset($data['agreed_dp_amount']) ? (int) $data['agreed_dp_amount'] : null;
                if ($dp !== null && $dp > $totals['total']) throw new FinanceRuleException('Nominal DP tidak boleh melebihi total transaksi.');

                $before = ['total' => (int) $locked->total, 'customer_id' => $locked->customer_id, 'channel' => $locked->channel->value];
                $beforeItems = $locked->items()->orderBy('id')->get()->map(fn (OrderItem $item) => [
                    'id' => $item->id,
                    'product_name' => $item->product_name_snapshot,
                    'options' => $item->options_snapshot,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $item->subtotal,
                    'price_status' => $item->price_status,
                ])->all();
                $locked->update([
                    'customer_id' => $customer->id,
                    'customer_name_snapshot' => trim($data['customer_name_snapshot']),
                    'channel' => $data['channel'], 'subtotal' => $totals['subtotal'],
                    'discount' => $totals['discount'], 'additional_fee' => $totals['additional_fee'], 'total' => $totals['total'],
                    'agreed_dp_amount' => $dp, 'payment_terms_note' => $data['payment_terms_note'] ?? null,
                    'notes' => $data['notes'] ?? null, 'internal_notes' => $data['internal_notes'] ?? null,
                    'updated_by_user_id' => $request->user()->id, 'ordered_at' => $data['ordered_at'],
                ]);
                $existingProductIds = $locked->items()->whereNotNull('product_id')->pluck('product_id')->all();
                $this->syncOrderItems($locked, $data['items'], $totals['items'], $existingProductIds);
                $afterItems = $locked->items()->orderBy('id')->get()->map(fn (OrderItem $item) => [
                    'id' => $item->id,
                    'product_name' => $item->product_name_snapshot,
                    'options' => $item->options_snapshot,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $item->subtotal,
                    'price_status' => $item->price_status,
                ])->all();
                $ledger->syncOrderStatus($locked);
                $audit->log($locked->type === OrderType::Manual ? 'order.manual_updated' : 'order.updated', $locked, null, [
                    'total' => ['old' => $before['total'], 'new' => $totals['total']],
                    'customer_id' => ['old' => $before['customer_id'], 'new' => $customer->id],
                    'channel' => ['old' => $before['channel'], 'new' => $data['channel']],
                    'items' => ['old' => $beforeItems, 'new' => $afterItems],
                ]);
            });
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->with('error', 'Nomor WhatsApp sudah terdaftar pada pelanggan lain. Pilih pelanggan tersebut dari daftar.');
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order berhasil diperbarui. Invoice yang sudah terbit tetap memakai snapshot saat diterbitkan.');
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $tab = $request->query('tab') === 'requests' ? 'requests' : 'orders';
        $statusEnum = $tab === 'requests' ? RequestStatus::class : OrderStatus::class;

        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['orders', 'requests'])],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum($statusEnum)],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'channel' => ['nullable', Rule::enum(OrderChannel::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $applySearch = $this->searchClosure($search);

        $orders = null;
        $requests = null;

        if ($tab === 'orders') {
            $orders = Order::query()
                ->with('customer')
                ->withCount('items')
                ->when($search !== '', fn ($q) => $q->where($applySearch))
                ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->when($filters['payment_status'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
                ->when($filters['channel'] ?? null, fn ($q, $v) => $q->where('channel', $v))
                ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('ordered_at', '>=', $v))
                ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('ordered_at', '<=', $v))
                ->orderByDesc('ordered_at')
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString();
        } else {
            $requests = OrderRequest::query()
                ->with('customer')
                ->when($search !== '', fn ($q) => $q->where($applySearch))
                ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->when($filters['channel'] ?? null, fn ($q, $v) => $q->where('channel', $v))
                ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('submitted_at', '>=', $v))
                ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('submitted_at', '<=', $v))
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString();
        }

        return view('admin.orders.index', [
            'tab' => $tab,
            'filters' => $filters,
            'orders' => $orders,
            'requests' => $requests,
            'orderCount' => Order::count(),
            'requestCount' => OrderRequest::count(),
            'newRequestCount' => OrderRequest::where('status', RequestStatus::New->value)->count(),
            'statusOptions' => $this->options($statusEnum),
            'paymentOptions' => $this->options(PaymentStatus::class),
            'channelOptions' => $this->options(OrderChannel::class),
        ]);
    }

    public function updateInternalNotes(Request $request, Order $order, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('update', $order);
        $data = $request->validate(['internal_notes' => ['nullable', 'string', 'max:5000']]);
        $before = $order->internal_notes;
        $order->update(['internal_notes' => $data['internal_notes'] ?? null, 'updated_by_user_id' => $request->user()->id]);
        if ($before !== $order->internal_notes) {
            $audit->log('order.internal_notes_updated', $order, null, ['internal_notes' => ['old' => $before, 'new' => $order->internal_notes]]);
        }

        return back()->with('success', 'Catatan internal order diperbarui.');
    }

    private function resolveManualCustomer(array $data, ?int $currentCustomerId = null): Customer
    {
        if (filled($data['customer_id'] ?? null)) {
            $customer = Customer::query()->whereKey($data['customer_id'])->lockForUpdate()->firstOrFail();
            if (! $customer->is_active && $customer->getKey() !== $currentCustomerId) {
                throw new FinanceRuleException('Pelanggan nonaktif tidak dapat dipilih untuk transaksi baru.');
            }

            return $customer;
        }

        $phone = PhoneNumber::normalize((string) $data['whatsapp_number']);
        if (Customer::query()->where('whatsapp_number', $phone)->lockForUpdate()->exists()) {
            throw new FinanceRuleException('Nomor WhatsApp sudah digunakan. Pilih pelanggan yang ada dari daftar.');
        }

        return Customer::create([
            'name' => trim($data['customer_name_snapshot']), 'whatsapp_number' => $phone,
            'email' => $data['email'] ?? null, 'is_active' => true,
        ]);
    }

    private function syncOrderItems(Order $order, array $items, array $subtotals, array $existingProductIds = []): void
    {
        $keptItemIds = [];
        foreach (array_values($items) as $index => $row) {
            $existingItem = filled($row['order_item_id'] ?? null)
                ? $order->items()->whereKey($row['order_item_id'])->first()
                : null;
            if (filled($row['order_item_id'] ?? null) && $existingItem === null) {
                throw new FinanceRuleException('Item transaksi tidak lagi tersedia. Muat ulang halaman lalu coba kembali.');
            }

            $product = null;
            if (filled($row['product_id'] ?? null)) {
                $productQuery = Product::query()->whereKey($row['product_id']);
                if (in_array((int) $row['product_id'], $existingProductIds, true)) {
                    $product = $productQuery->firstOrFail();
                } else {
                    $product = $productQuery->where('status', 'active')->firstOrFail();
                }
            }

            $sameProduct = $existingItem && (int) $existingItem->product_id === (int) ($product?->id ?? 0);
            $attributes = [
                'order_id' => $order->id, 'product_id' => $product?->id,
                'product_name_snapshot' => $sameProduct
                    ? $existingItem->product_name_snapshot
                    : trim((string) ($product?->name ?? $row['name'])),
                'options_snapshot' => $sameProduct ? ($existingItem->options_snapshot ?? []) : [],
                'quantity' => (int) $row['quantity'],
                'price_model' => $sameProduct ? $existingItem->price_model : ($product?->price_model ?? 'custom'),
                'unit_price' => (int) $row['unit_price'],
                'subtotal' => (int) $subtotals[$index], 'price_status' => OrderItem::PRICE_FINAL,
                'description' => array_key_exists('description', $row) ? $row['description'] : $existingItem?->description,
            ];

            if ($existingItem) {
                $existingItem->update($attributes);
                $keptItemIds[] = $existingItem->getKey();
            } else {
                $created = OrderItem::create($attributes);
                $keptItemIds[] = $created->getKey();
            }
        }

        $order->items()->whereNotIn('id', $keptItemIds)->delete();
    }

    public function show(Order $order, PaymentLedgerService $ledger, StatusTransitionService $transitions): View
    {
        Gate::authorize('view', $order);

        $order->load(['customer', 'items', 'sourceRequest', 'paymentProofs.payment', 'paymentProofs.reviewedBy']);
        $order->load(['customer', 'items', 'sourceRequest', 'payments.refunds', 'refunds.payment', 'invoices.snapshot', 'invoices.revises', 'statusHistory.changedBy']);

        $itemIds = $order->items->pluck('id');

        $attachments = OrderAttachment::query()
            ->where('status', AttachmentStatus::Submitted->value)
            ->where(function ($q) use ($order, $itemIds) {
                $q->where('order_id', $order->id)
                    ->orWhereIn('order_item_id', $itemIds)
                    ->when($order->source_request_id, fn ($q, $id) => $q->orWhere('order_request_id', $id));
            })
            ->orderBy('id')
            ->get();
        $hasUnfinalizedItems = $order->items->contains(fn (OrderItem $item) => $item->price_status !== OrderItem::PRICE_FINAL);
        $orderStatusOptions = collect($transitions->allowedOrderTransitions($order->status, $requestOwner = auth()->user()->isOwner()));
        if ($hasUnfinalizedItems) $orderStatusOptions = $orderStatusOptions->reject(fn ($status) => $status !== OrderStatus::Cancelled);

        // Status pengerjaan, histori, pembayaran, dan refund (FIN-FR-008, 009, 010, 016, 019).
        $isOwner = auth()->user()?->isOwner() ?? false;

        $payments = Payment::query()
            ->where('order_id', $order->id)
            ->with(['recordedBy', 'voidedBy'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        $refunds = Refund::query()
            ->where('order_id', $order->id)
            ->with(['payment', 'recordedBy'])
            ->orderByDesc('refund_date')
            ->orderByDesc('id')
            ->get();

        try {
            $ledger = $ledgerService->summary($order);
            $ledgerError = null;
        } catch (FinanceRuleException $e) {
            $ledger = null;
            $ledgerError = $e->getMessage();
        }

        $refundable = $payments
            ->mapWithKeys(fn (Payment $payment) => [
                $payment->id => $payment->isValid()
                    ? max(0, (int) $payment->amount - $ledgerService->completedRefundsForPayment($payment))
                    : 0,
            ])
            ->all();

        return view('admin.orders.show', [
            'order' => $order,
            'orderRequest' => null,
            'customer' => $order->customer,
            'attachments' => $attachments,
            'isOwner' => $isOwner,
            'ledger' => $ledger,
            'ledgerError' => $ledgerError,
            'payments' => $payments,
            'paymentProofs' => $order->paymentProofs->sortByDesc('id')->values(),
            'refunds' => $refunds,
            'refundable' => $refundable,
            'statusHistory' => OrderStatusHistory::query()
                ->where('order_id', $order->id)
                ->with('changedBy')
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->get(),
            // Pilihan status manual; pembatalan punya tombol sendiri (Owner).
            'statusTargets' => collect($transitions->allowedOrderTransitions($order->status, $isOwner))
            'ledger' => $ledger->summarizeOrder($order),
            'hasUnfinalizedItems' => $hasUnfinalizedItems,
            'orderStatusTargets' => $orderStatusOptions
                ->reject(fn ($status) => $status === OrderStatus::Cancelled)
                ->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all(),
            'canCancelOrder' => $requestOwner && in_array(OrderStatus::Cancelled, $transitions->allowedOrderTransitions($order->status, true), true),
        ]);
    }

    public function showRequest(
        OrderRequest $orderRequest,
        StatusTransitionService $transitions,
        RequestConversionService $conversion,
    ): View {
        // Request tidak punya policy sendiri; hak lihat sama dengan order.
        Gate::authorize('viewAny', Order::class);

        $orderRequest->load(['customer', 'product', 'convertedOrder']);

        $attachments = $orderRequest->attachments()
            ->where('status', AttachmentStatus::Submitted->value)
            ->orderBy('id')
            ->get();

        return view('admin.orders.show', [
            'order' => null,
            'orderRequest' => $orderRequest,
            'customer' => $orderRequest->customer,
            'attachments' => $attachments,
            // Pilihan status manual diambil dari aturan tim; "Penawaran Dikirim" lewat form penawaran.
            'manualTargets' => collect($transitions->allowedRequestTransitions($orderRequest->status))
                ->reject(fn ($status) => $status === RequestStatus::QuotationSent)
                ->mapWithKeys(fn ($status) => [$status->value => $status->label()])
                ->all(),
            'canQuote' => QuotationService::canQuote($orderRequest),
            'canConvert' => $conversion->canConvert($orderRequest),
            'convertBlocker' => $conversion->blocker($orderRequest),
        ]);
    }

    /** Cari di kode, nama pelanggan, dan nomor WhatsApp. */
    private function searchClosure(string $search): \Closure
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $digits = preg_replace('/\D+/', '', $search) ?? '';
        $phoneLike = strlen($digits) >= 3 ? '%'.PhoneNumber::normalize($search).'%' : null;

        return function ($query) use ($like, $phoneLike) {
            $query->where('code', 'like', $like)
                ->orWhere('customer_name_snapshot', 'like', $like)
                ->orWhereHas('customer', function ($customer) use ($like, $phoneLike) {
                    $customer->where('name', 'like', $like);

                    if ($phoneLike) {
                        $customer->orWhere('whatsapp_number', 'like', $phoneLike);
                    }
                });
        };
    }

    /** @return array<string, string> value => label */
    private function options(string $enumClass): array
    {
        return collect($enumClass::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()])
            ->all();
    }
}
