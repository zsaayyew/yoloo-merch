@extends('layouts.admin')

@section('title', 'Invoice')

@section('content')
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Keuangan</p>
            <h1 class="mt-2 text-3xl font-black text-[#17383B]">Invoice</h1>
            <p class="mt-2 text-sm text-[#17383B]/70">Invoice PDF diambil dari snapshot saat diterbitkan dan tersimpan di histori transaksi.</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#17383B]">Lihat pesanan</a>
    </header>

    <div class="mt-6 overflow-hidden rounded-3xl border border-[#17383B]/10 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-[#F2F8F7] text-xs uppercase tracking-wide text-[#17383B]/65"><tr><th class="px-5 py-4">Nomor invoice</th><th class="px-5 py-4">Pelanggan / order</th><th class="px-5 py-4">Diterbitkan</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Revisi dari</th><th class="px-5 py-4">Aksi</th></tr></thead>
                <tbody class="divide-y divide-[#17383B]/8">
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="px-5 py-4 font-bold text-[#17383B]">{{ $invoice->invoice_number }}</td>
                            <td class="px-5 py-4"><span class="block font-semibold">{{ data_get($invoice->snapshot?->snapshot, 'customer.name', $invoice->order?->customer_name_snapshot ?? $invoice->order?->customer?->name ?? 'Pelanggan') }}</span><span class="mt-1 block text-xs text-[#17383B]/60">{{ $invoice->order?->code }}</span></td>
                            <td class="px-5 py-4">{{ $invoice->issued_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $invoice->status === 'issued' ? 'bg-[#DDF4F1] text-[#124f53]' : 'bg-gray-100 text-gray-600' }}">{{ $invoice->status === 'issued' ? 'Terbit' : 'Dibatalkan' }}</span></td>
                            <td class="px-5 py-4">{{ $invoice->revises?->invoice_number ?? '—' }}</td>
                            <td class="px-5 py-4"><a href="{{ route('admin.invoices.show', $invoice) }}" class="font-bold text-[#124f53] underline">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-[#17383B]/65">Belum ada invoice diterbitkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-[#17383B]/10 px-5 py-4">{{ $invoices->links() }}</div>
    </div>
@endsection
