@extends('layouts.admin')

@section('title', 'Laporan')

@section('content')
    <header><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Keuangan</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">Laporan operasional</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-[#17383B]/70">Penjualan memakai tanggal order; pembayaran, refund, dan pengeluaran masing-masing memakai tanggal pencatatan. Selisih kas sederhana bukan laporan laba rugi.</p></header>
    <form method="GET" action="{{ route('admin.reports.index') }}" class="mt-6 grid gap-3 rounded-3xl border border-[#17383B]/10 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-4"><label class="text-sm font-bold">Dari tanggal<input type="date" name="from" value="{{ $filters['from'] }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 px-3"></label><label class="text-sm font-bold">Sampai tanggal<input type="date" name="to" value="{{ $filters['to'] }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 px-3"></label><label class="text-sm font-bold">Kategori biaya<select name="expense_category_id" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 px-3"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['expense_category_id'] ?? '')==$category->id)>{{ $category->name }}</option>@endforeach</select></label><label class="text-sm font-bold">Kanal order<select name="channel" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 px-3"><option value="">Semua kanal</option>@foreach($channels as $value=>$label)<option value="{{ $value }}" @selected(($filters['channel'] ?? '')===$value)>{{ $label }}</option>@endforeach</select></label><div class="flex gap-2 sm:col-span-2 xl:col-span-4"><button class="min-h-11 rounded-full bg-[#17383B] px-5 font-bold text-white">Terapkan</button><a href="{{ route('admin.reports.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 px-5 font-bold">Reset</a></div></form>

    @php($totals = $report['totals'])
    <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach(['sales'=>'Penjualan', 'valid_payments'=>'Pembayaran valid', 'completed_refunds'=>'Refund selesai', 'net_payments'=>'Pembayaran bersih', 'remaining'=>'Sisa tagihan', 'materials'=>'Pembelian bahan', 'operational'=>'Pengeluaran operasional', 'expenses'=>'Total pengeluaran', 'simple_cash_difference'=>'Selisih kas sederhana'] as $key=>$label)
            <article class="rounded-2xl border border-[#17383B]/10 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-[#17383B]/60">{{ $label }}</p><p class="mt-2 text-xl font-black text-[#17383B]">Rp {{ number_format($totals[$key],0,',','.') }}</p></article>
        @endforeach
    </section>

    @php($sections = [
        'sales' => ['Penjualan', ['Order','Tanggal','Pelanggan','Kanal','Total']],
        'payments' => ['Pembayaran valid', ['Tanggal','Order','Pelanggan','Nominal','Referensi']],
        'refunds' => ['Refund selesai', ['Tanggal','Order','Pelanggan','Nominal','Alasan']],
        'materials' => ['Pembelian bahan', ['Tanggal','Kategori','Barang','Pemasok','Total']],
        'operational' => ['Pengeluaran operasional', ['Tanggal','Kategori','Barang','Pemasok','Total']],
    ])
    @foreach($sections as $key=>$section)
        <details class="mt-4 overflow-hidden rounded-3xl border border-[#17383B]/10 bg-white shadow-sm" @if($loop->first) open @endif>
            <summary class="cursor-pointer px-5 py-4 font-black text-[#17383B]">{{ $section[0] }} <span class="ml-2 text-xs font-medium text-[#17383B]/60">{{ $report[$key]->total() }} catatan</span></summary>
            <div class="overflow-x-auto border-t border-[#17383B]/10"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-[#F2F8F7] text-xs uppercase tracking-wide text-[#17383B]/65"><tr>@foreach($section[1] as $heading)<th class="px-5 py-3">{{ $heading }}</th>@endforeach</tr></thead><tbody class="divide-y divide-[#17383B]/8">
                @forelse($report[$key] as $row)
                    @if($key==='sales')<tr><td class="px-5 py-3 font-bold">{{ $row->code }}</td><td class="px-5 py-3">{{ $row->ordered_at?->format('d/m/Y') }}</td><td class="px-5 py-3">{{ $row->customer_name_snapshot ?? $row->customer?->name }}</td><td class="px-5 py-3">{{ $row->channel->label() }}</td><td class="px-5 py-3 font-bold">Rp {{ number_format($row->total,0,',','.') }}</td></tr>
                    @elseif($key==='payments')<tr><td class="px-5 py-3">{{ $row->paid_at?->format('d/m/Y') }}</td><td class="px-5 py-3 font-bold">{{ $row->order?->code }}</td><td class="px-5 py-3">{{ $row->order?->customer_name_snapshot ?? $row->order?->customer?->name }}</td><td class="px-5 py-3 font-bold">Rp {{ number_format($row->amount,0,',','.') }}</td><td class="px-5 py-3">{{ $row->reference ?: '—' }}</td></tr>
                    @elseif($key==='refunds')<tr><td class="px-5 py-3">{{ $row->refunded_at?->format('d/m/Y') }}</td><td class="px-5 py-3 font-bold">{{ $row->order?->code }}</td><td class="px-5 py-3">{{ $row->order?->customer_name_snapshot ?? $row->order?->customer?->name }}</td><td class="px-5 py-3 font-bold">Rp {{ number_format($row->amount,0,',','.') }}</td><td class="px-5 py-3">{{ $row->reason }}</td></tr>
                    @else<tr><td class="px-5 py-3">{{ $row->expense_date?->format('d/m/Y') }}</td><td class="px-5 py-3">{{ $row->category?->name }}</td><td class="px-5 py-3 font-bold">{{ $row->item_name }}</td><td class="px-5 py-3">{{ $row->supplier ?: '—' }}</td><td class="px-5 py-3 font-bold">Rp {{ number_format($row->total_amount,0,',','.') }}</td></tr>@endif
                @empty<tr><td colspan="5" class="px-5 py-8 text-center text-[#17383B]/60">Tidak ada data pada periode ini.</td></tr>@endforelse
            </tbody></table></div><div class="border-t border-[#17383B]/10 px-5 py-3">{{ $report[$key]->links() }}</div>
        </details>
    @endforeach
@endsection
