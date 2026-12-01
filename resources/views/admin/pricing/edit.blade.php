{{-- PAGE-ADM-004: versioned product price configuration. --}}
@extends('layouts.admin')
@section('title', 'Konfigurasi Harga')
@section('content')
@php($config = $configuration?->config ?? [])
<div class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <header><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Katalog / Harga</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">Tarif {{ $product->name }}</h1><p class="mt-2 text-sm leading-6 text-[#17383B]/70">Nilai berikut adalah konfigurasi tarif, bukan komitmen harga final untuk transaksi.</p></header>
    <form method="POST" action="{{ route('admin.pricing.update', $product) }}" class="space-y-6 rounded-3xl border border-[#17383B]/10 bg-white p-5 shadow-sm sm:p-8">
        @csrf @method('PUT')
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="block text-sm font-bold text-[#17383B]">Model harga<select name="price_model" required class="mt-2 block w-full"><option value="fixed" @selected(old('price_model', $product->price_model) === 'fixed')>Harga tetap</option><option value="starting_from" @selected(old('price_model', $product->price_model) === 'starting_from')>Harga mulai dari</option><option value="calculator" @selected(old('price_model', $product->price_model) === 'calculator')>Kalkulator estimasi</option></select>@error('price_model')<span class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
            <label class="block text-sm font-bold text-[#17383B]">Tarif dasar (Rupiah)<input type="number" name="base_price" min="0" step="1" required value="{{ old('base_price', $configuration?->base_price) }}" class="mt-2 block w-full">@error('base_price')<span class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
            <label class="block text-sm font-bold text-[#17383B]">Mulai berlaku<input type="date" name="effective_date" required value="{{ old('effective_date', today()->toDateString()) }}" class="mt-2 block w-full">@error('effective_date')<span class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
            <label class="block text-sm font-bold text-[#17383B]">Minimum jumlah<input type="number" name="minimum_quantity" min="1" value="{{ old('minimum_quantity', $config['minimum_quantity'] ?? 1) }}" class="mt-2 block w-full"></label>
            <label class="block text-sm font-bold text-[#17383B]">Maksimum jumlah (opsional)<input type="number" name="maximum_quantity" min="1" value="{{ old('maximum_quantity', $config['maximum_quantity'] ?? '') }}" class="mt-2 block w-full"></label>
            <label class="block text-sm font-bold text-[#17383B]">Biaya tambahan tetap<input type="number" name="extra_fee" min="0" value="{{ old('extra_fee', $config['extra_fee'] ?? 0) }}" class="mt-2 block w-full"></label>
            <label class="block text-sm font-bold text-[#17383B]">Minimum total pesanan<input type="number" name="minimum_total" min="0" value="{{ old('minimum_total', $config['minimum_total'] ?? 0) }}" class="mt-2 block w-full"></label>
        </div>
        <div class="space-y-5 border-t border-[#17383B]/10 pt-5">
            <h2 class="text-lg font-extrabold text-[#17383B]">Aturan kalkulator (opsional)</h2>
            <label class="block text-sm font-bold text-[#17383B]">Diskon per jumlah (JSON)<textarea name="quantity_tiers" rows="4" class="mt-2 block w-full font-mono text-xs" placeholder='[{"min":50,"max":99,"discount_per_unit":500}]'>{{ old('quantity_tiers', isset($config['quantity_tiers']) ? json_encode($config['quantity_tiers'], JSON_PRETTY_PRINT) : '') }}</textarea><span class="mt-1 block font-normal text-[#17383B]/60">Format: [{"min":50,"max":99,"discount_per_unit":500}].</span>@error('quantity_tiers')<span class="mt-1 block text-sm text-red-700">JSON tidak valid.</span>@enderror</label>
            <label class="block text-sm font-bold text-[#17383B]">Tambahan harga per opsi (JSON)<textarea name="option_surcharges" rows="4" class="mt-2 block w-full font-mono text-xs" placeholder='{"12":1000,"13":2500}'>{{ old('option_surcharges', isset($config['option_surcharges']) ? json_encode($config['option_surcharges'], JSON_PRETTY_PRINT) : '') }}</textarea><span class="mt-1 block font-normal text-[#17383B]/60">Gunakan format {ID nilai opsi: tambahan harga}. ID dan nama opsi aktif untuk produk ini tersedia di bawah.</span>@error('option_surcharges')<span class="mt-1 block text-sm text-red-700">JSON tidak valid.</span>@enderror</label>
            <div class="rounded-2xl border border-[#17383B]/10 bg-[#F8F8F8] p-4">
                <h3 class="text-sm font-extrabold text-[#17383B]">ID opsi aktif untuk produk ini</h3>
                @if ($optionValues->isNotEmpty())
                    <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($optionValues as $option)
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-white px-3 py-2 text-sm">
                                <dt class="text-[#17383B]/75">{{ $option['group'] }} · {{ $option['label'] }}</dt>
                                <dd class="shrink-0 rounded-full bg-[#DDF4F1] px-2.5 py-1 font-mono text-xs font-bold text-[#124f53]">ID {{ $option['id'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="mt-2 text-sm leading-6 text-[#17383B]/70">Belum ada opsi aktif. Tambahkan grup dan nilai opsi dari halaman edit produk sebelum mengatur biaya tambahan opsi.</p>
                @endif
            </div>
            <label class="block text-sm font-bold text-[#17383B]">Tarif kombinasi opsi (JSON, opsional)<textarea name="matrix" rows="4" class="mt-2 block w-full font-mono text-xs" placeholder='[{"option_value_ids":[12,13],"additional_price":3000}]'>{{ old('matrix', isset($config['matrix']) ? json_encode($config['matrix'], JSON_PRETTY_PRINT) : '') }}</textarea><span class="mt-1 block font-normal text-[#17383B]/60">Jika diisi, setiap kombinasi pilihan harus memiliki tepat satu aturan.</span>@error('matrix')<span class="mt-1 block text-sm text-red-700">JSON tidak valid.</span>@enderror</label>
        </div>
        <div class="flex flex-wrap gap-3 border-t border-[#17383B]/10 pt-5"><button class="min-h-12 rounded-full bg-[#17383B] px-6 font-bold text-white">Simpan versi tarif</button><a href="{{ route('admin.pricing.index') }}" class="inline-flex min-h-12 items-center rounded-full border border-[#17383B]/20 px-6 font-bold text-[#17383B]">Kembali</a></div>
    </form>
</div>
@endsection
