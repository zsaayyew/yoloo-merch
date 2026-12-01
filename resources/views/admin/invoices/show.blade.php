@extends('layouts.admin')

@section('title', $invoice->invoice_number)

@section('content')
    @php($invoiceSnapshot = $invoice->snapshot?->snapshot ?? [])
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Keuangan / Invoice</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">{{ $invoice->invoice_number }}</h1><p class="mt-2 text-sm text-[#17383B]/70">Order {{ $invoice->order?->code }} · {{ data_get($invoiceSnapshot, 'customer.name', $invoice->order?->customer_name_snapshot ?? $invoice->order?->customer?->name) }}</p></div>
        <div class="flex flex-wrap gap-2"><a href="{{ route('admin.invoices.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#17383B]">Kembali</a><a href="{{ route('admin.invoices.download', $invoice) }}" class="inline-flex min-h-11 items-center rounded-full bg-[#17383B] px-5 font-bold text-white">Unduh PDF</a></div>
    </header>

    <section class="mt-6 grid gap-5 lg:grid-cols-[1.3fr_.7fr]">
        <div class="rounded-3xl border border-[#17383B]/10 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-sm text-[#17383B]/60">Status</p><p class="mt-1 text-lg font-bold text-[#17383B]">{{ $invoice->status === 'issued' ? 'Terbit' : 'Dibatalkan' }}</p></div><div class="text-right"><p class="text-sm text-[#17383B]/60">Tanggal terbit</p><p class="mt-1 font-semibold">{{ $invoice->issued_at?->format('d/m/Y H:i') }}</p></div></div>
            @if ($invoice->revises)<p class="mt-4 rounded-2xl bg-[#FFF3DA] p-4 text-sm text-[#17383B]">Revisi dari <a class="font-bold underline" href="{{ route('admin.invoices.show', $invoice->revises) }}">{{ $invoice->revises->invoice_number }}</a>.</p>@endif
            @if ($invoice->cancellation_reason)<p class="mt-4 rounded-2xl bg-red-50 p-4 text-sm text-red-900"><strong>Dibatalkan:</strong> {{ $invoice->cancellation_reason }}</p>@endif
            @php($snapshot = $invoiceSnapshot)
            @if (!empty($snapshot['totals']))
                <dl class="mt-6 grid gap-3 sm:grid-cols-2">@foreach (['total' => 'Total tagihan', 'valid_payments' => 'Pembayaran valid', 'completed_refunds' => 'Refund selesai', 'net_payment' => 'Pembayaran bersih', 'remaining' => 'Sisa tagihan'] as $key => $label)<div class="rounded-2xl bg-[#F7FAF9] p-4"><dt class="text-xs font-semibold uppercase tracking-wide text-[#17383B]/60">{{ $label }}</dt><dd class="mt-1 font-bold text-[#17383B]">Rp {{ number_format((int) ($snapshot['totals'][$key] ?? 0), 0, ',', '.') }}</dd></div>@endforeach</dl>
            @endif
            @if ($invoice->status === 'issued' && auth()->user()->isOwner())
                <div class="mt-6 grid gap-4 border-t border-[#17383B]/10 pt-6 md:grid-cols-2">
                    <form method="POST" action="{{ route('admin.invoices.revise', $invoice) }}" class="space-y-3 rounded-2xl bg-[#F7FAF9] p-4">@csrf @method('POST')<h2 class="font-bold text-[#17383B]">Terbitkan revisi</h2><label class="block text-sm font-semibold">Alasan revisi<textarea name="reason" required minlength="5" maxlength="2000" rows="2" class="mt-1 w-full rounded-xl border border-[#17383B]/20 px-3 py-2">{{ old('reason') }}</textarea></label><label class="block text-sm font-semibold">Jatuh tempo (opsional)<input type="date" name="due_at" value="{{ old('due_at') }}" class="mt-1 w-full rounded-xl border border-[#17383B]/20 px-3 py-2"></label><label class="block text-sm font-semibold">Ketentuan<textarea name="terms" maxlength="2000" rows="2" class="mt-1 w-full rounded-xl border border-[#17383B]/20 px-3 py-2">{{ old('terms') }}</textarea></label><button class="min-h-10 rounded-full bg-[#17383B] px-4 text-sm font-bold text-white">Terbitkan invoice revisi</button></form>
                    <form method="POST" action="{{ route('admin.invoices.cancel', $invoice) }}" class="space-y-3 rounded-2xl bg-red-50 p-4">@csrf @method('PATCH')<h2 class="font-bold text-red-900">Batalkan invoice</h2><p class="text-sm text-red-800">Invoice tetap tersimpan dan tidak dapat diterbitkan ulang.</p><label class="block text-sm font-semibold text-red-900">Alasan<textarea name="reason" required minlength="5" maxlength="2000" rows="2" class="mt-1 w-full rounded-xl border border-red-200 px-3 py-2">{{ old('reason') }}</textarea></label><button class="min-h-10 rounded-full border border-red-300 px-4 text-sm font-bold text-red-800" onclick="return confirm('Batalkan invoice ini?')">Batalkan invoice</button></form>
                </div>
            @endif
        </div>
        <aside class="rounded-3xl border border-[#17383B]/10 bg-white p-6 shadow-sm"><h2 class="text-lg font-black text-[#17383B]">Snapshot</h2><p class="mt-2 text-sm leading-6 text-[#17383B]/70">Isi invoice ini dikunci saat diterbitkan. Perubahan order berikutnya tidak mengubah dokumen ini.</p><div class="mt-5"><a href="{{ route('admin.invoices.download', $invoice) }}" class="font-bold text-[#124f53] underline">Buka / unduh PDF</a></div>@if($invoice->cancelled_at)<p class="mt-5 text-xs text-[#17383B]/60">Dibatalkan {{ $invoice->cancelled_at->format('d/m/Y H:i') }}</p>@endif</aside>
    </section>
@endsection
