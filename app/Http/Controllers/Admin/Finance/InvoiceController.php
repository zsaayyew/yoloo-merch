<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\CancelInvoiceRequest;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\Finance\FinanceRuleException;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InvoiceController extends Controller
{
    public function index(): View
    {
        return view('admin.invoices.index', [
            'invoices' => Invoice::query()->with(['order.customer', 'revises'])->latest('issued_at')->paginate(20),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        return view('admin.invoices.show', ['invoice' => $invoice->load(['order.customer', 'snapshot', 'revises', 'revisions'])]);
    }

    public function store(Request $request, Order $order, InvoiceService $invoices): RedirectResponse
    {
        $data = $request->validate([
            'due_at' => ['nullable', 'date'],
            'terms' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $invoice = $invoices->issue($order, $request->user(), $data['due_at'] ?? null, $data['terms'] ?? null);
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'Invoice gagal diterbitkan. Tidak ada invoice yang disimpan. Silakan coba kembali.');
        }

        return redirect()->route('admin.invoices.show', $invoice)->with('success', 'Invoice '.$invoice->invoice_number.' berhasil diterbitkan.');
    }

    public function download(Invoice $invoice): StreamedResponse
    {
        abort_unless($invoice->pdf_file_path && Storage::disk('local')->exists($invoice->pdf_file_path), 404);

        return Storage::disk('local')->download($invoice->pdf_file_path, $invoice->invoice_number.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function revise(CancelInvoiceRequest $request, Invoice $invoice, InvoiceService $invoices): RedirectResponse
    {
        try {
            $replacement = $invoices->revise(
                $invoice,
                $request->user(),
                $request->validated('reason'),
                $request->validated('due_at'),
                $request->validated('terms'),
            );
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'Revisi gagal dibuat. Invoice sebelumnya tetap tersimpan dan aktif.');
        }

        return redirect()->route('admin.invoices.show', $replacement)->with('success', 'Invoice baru '.$replacement->invoice_number.' diterbitkan sebagai revisi.');
    }

    public function cancel(CancelInvoiceRequest $request, Invoice $invoice, InvoiceService $invoices): RedirectResponse
    {
        try {
            $invoices->cancel($invoice, $request->user(), $request->validated('reason'));
        } catch (FinanceRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Invoice dibatalkan dan tetap tersedia dalam histori.');
    }
}
