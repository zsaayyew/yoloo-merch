{{-- PAGE-ADM-004: price configuration list. --}}
@extends('layouts.admin')
@section('title', 'Konfigurasi Harga')
@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <header><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Katalog</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">Konfigurasi Harga</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-[#17383B]/70">Tarif baru membuat versi konfigurasi. Order yang sudah dibuat tetap memakai snapshot lama.</p></header>
    <div class="overflow-hidden rounded-3xl border border-[#17383B]/10 bg-white shadow-sm"><div class="overflow-x-auto"><table class="w-full min-w-[48rem] text-left text-sm"><thead class="bg-[#DDF4F1]"><tr><th class="px-5 py-4">Produk</th><th class="px-5 py-4">Model harga</th><th class="px-5 py-4">Tarif aktif</th><th class="px-5 py-4">Versi</th><th class="px-5 py-4">Aksi</th></tr></thead><tbody class="divide-y divide-[#17383B]/10">
        @forelse ($products as $product) @php($current = $product->pricingConfigurations->first())<tr class="hover:bg-[#F8F8F8]"><td class="px-5 py-4 font-bold text-[#17383B]">{{ $product->name }}</td><td class="px-5 py-4">{{ \App\Services\Catalog\CatalogData::PRICE_MODELS[$product->price_model] ?? $product->price_model }}</td><td class="px-5 py-4">{{ $current ? 'Rp '.number_format($current->base_price, 0, ',', '.') : 'Belum diatur' }}</td><td class="px-5 py-4">{{ $current?->version ?? '—' }}</td><td class="px-5 py-4">@if ($product->price_model === 'quotation')<span class="text-xs text-[#17383B]/60">Tidak memakai tarif otomatis</span>@else<a class="font-bold text-[#124f53] underline underline-offset-4" href="{{ route('admin.pricing.edit', $product) }}">Atur tarif</a>@endif</td></tr>@empty<tr><td colspan="5" class="px-5 py-12 text-center text-[#17383B]/65">Belum ada produk.</td></tr>@endforelse
        </tbody></table></div>@if ($products->hasPages())<div class="border-t border-[#17383B]/10 px-5 py-4">{{ $products->links() }}</div>@endif</div>
</div>
@endsection
