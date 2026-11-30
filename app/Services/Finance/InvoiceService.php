<?php

namespace App\Services\Finance;

use App\Models\Invoice;
use App\Models\InvoiceSnapshot;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class InvoiceService
{
    public function __construct(
        private readonly PaymentLedgerService $ledger,
        private readonly AuditLogger $audit,
    ) {}

    /** Terbitkan invoice baru berdasarkan snapshot yang tidak dapat diubah. */
    public function issue(Order $order, User $actor, ?string $dueAt = null, ?string $terms = null, ?Invoice $revises = null): Invoice
    {
        $path = null;

        try {
            return DB::transaction(function () use ($order, $actor, $dueAt, $terms, $revises, &$path): Invoice {
                $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
                $lockedOrder->load(['customer', 'items']);

                if ($lockedOrder->status?->value === 'cancelled') {
                    throw new FinanceRuleException('Invoice tidak dapat diterbitkan untuk transaksi yang dibatalkan.');
                }

                if ($lockedOrder->items->isEmpty()) {
                    throw new FinanceRuleException('Invoice memerlukan minimal satu item transaksi.');
                }

                if ($lockedOrder->items->contains(fn (OrderItem $item) => $item->price_status !== OrderItem::PRICE_FINAL)) {
                    throw new FinanceRuleException('Invoice hanya dapat diterbitkan setelah harga seluruh item ditetapkan final.');
                }

                if ($revises && ($revises->order_id !== $lockedOrder->id || $revises->status !== 'issued')) {
                    throw new FinanceRuleException('Hanya invoice aktif pada transaksi yang sama yang dapat direvisi.');
                }

                if (! $revises && $lockedOrder->invoices()->where('status', 'issued')->exists()) {
                    throw new FinanceRuleException('Transaksi ini sudah memiliki invoice aktif. Gunakan alur revisi Owner jika perlu koreksi.');
                }

                $financials = $this->ledger->summarizeOrder($lockedOrder);
                $settings = SiteSetting::query()
                    ->whereIn('key', ['business_name', 'contact_address', 'contact_email', 'contact_whatsapp'])
                    ->pluck('value', 'key');

                $invoice = Invoice::create([
                    'order_id' => $lockedOrder->id,
                    'invoice_number' => 'INV-TEMP-'.Str::uuid(),
                    'issued_at' => now(),
                    'due_at' => $dueAt ?: null,
                    'status' => 'issued',
                    'revises_invoice_id' => $revises?->id,
                    'terms' => $terms,
                    'issued_by_user_id' => $actor->id,
                ]);
                $number = 'INV-'.now()->format('Ym').'-'.str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT);
                $invoice->update(['invoice_number' => $number]);

                $snapshot = [
                    'business' => [
                        'name' => $settings['business_name'] ?? 'YOLOO Merch',
                        'address' => $settings['contact_address'] ?? null,
                        'email' => $settings['contact_email'] ?? null,
                        'whatsapp' => $settings['contact_whatsapp'] ?? null,
                    ],
                    'customer' => [
                        'name' => $lockedOrder->customer_name_snapshot ?: $lockedOrder->customer?->name,
                        'whatsapp' => $lockedOrder->customer?->whatsapp_number,
                        'email' => $lockedOrder->customer?->email,
                    ],
                    'invoice' => [
                        'number' => $number,
                        'issued_at' => $invoice->issued_at->toIso8601String(),
                        'due_at' => $invoice->due_at?->toDateString(),
                        'order_code' => $lockedOrder->code,
                        'revises_invoice' => $revises?->invoice_number,
                        'terms' => $terms,
                    ],
                    'items' => $lockedOrder->items->map(fn ($item) => [
                        'name' => $item->product_name_snapshot,
                        'description' => $item->description,
                        'options' => $item->options_snapshot,
                        'quantity' => (int) $item->quantity,
                        'unit_price' => (int) $item->unit_price,
                        'subtotal' => (int) $item->subtotal,
                    ])->values()->all(),
                    'totals' => [
                        'subtotal' => (int) $lockedOrder->subtotal,
                        'discount' => (int) $lockedOrder->discount,
                        'additional_fee' => (int) $lockedOrder->additional_fee,
                        'total' => (int) $lockedOrder->total,
                        'valid_payments' => $financials['valid_payments_total'],
                        'completed_refunds' => $financials['completed_refunds_total'],
                        'net_payment' => $financials['net_payment'],
                        'remaining' => $financials['remaining'],
                    ],
                ];

                InvoiceSnapshot::create(['invoice_id' => $invoice->id, 'snapshot' => $snapshot]);

                $bytes = Pdf::loadView('admin.invoices.pdf', ['snapshot' => $snapshot])
                    ->setPaper('a4')
                    ->output();
                $path = 'invoice-pdfs/'.$number.'.pdf';

                if (! Storage::disk('local')->put($path, $bytes)) {
                    throw new RuntimeException('File PDF invoice gagal disimpan.');
                }

                $invoice->update(['pdf_file_path' => $path]);
                $this->audit->log('invoice.issued', $invoice, null, [
                    'invoice_number' => ['old' => null, 'new' => $number],
                    'order_id' => ['old' => null, 'new' => $lockedOrder->id],
                ]);

                return $invoice->fresh(['order.customer', 'snapshot', 'revises']);
            });
        } catch (Throwable $exception) {
            if ($path) Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    /** Revisi dibuat utuh dahulu, lalu invoice lama dibatalkan dalam transaksi yang sama. */
    public function revise(Invoice $invoice, User $actor, string $reason, ?string $dueAt = null, ?string $terms = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor, $reason, $dueAt, $terms): Invoice {
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'issued') {
                throw new FinanceRuleException('Hanya invoice berstatus Terbit yang dapat direvisi.');
            }

            $replacement = $this->issue($locked->order, $actor, $dueAt, $terms, $locked);
            $locked->update([
                'status' => 'cancelled',
                'cancelled_by_user_id' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => trim($reason),
            ]);
            $this->audit->log('invoice.revised', $locked, trim($reason), [
                'status' => ['old' => 'issued', 'new' => 'cancelled'],
                'replacement_invoice_id' => ['old' => null, 'new' => $replacement->id],
            ]);

            return $replacement;
        });
    }

    public function cancel(Invoice $invoice, User $actor, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor, $reason): Invoice {
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'issued') {
                throw new FinanceRuleException('Hanya invoice berstatus Terbit yang dapat dibatalkan.');
            }

            $locked->update([
                'status' => 'cancelled',
                'cancelled_by_user_id' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => trim($reason),
            ]);
            $this->audit->log('invoice.cancelled', $locked, trim($reason), [
                'status' => ['old' => 'issued', 'new' => 'cancelled'],
            ]);

            return $locked->fresh(['order.customer', 'snapshot']);
        });
    }
}
