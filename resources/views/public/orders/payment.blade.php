{{-- PAGE-ORD-008: pembayaran QRIS untuk direct order; nilai diambil dari snapshot database. --}}
@extends('layouts.public')

@section('title', 'Pembayaran Pesanan '.$order->code)

@section('content')
    @php($estimate = $order->estimated_total ?? $order->total)

    <section class="mx-auto max-w-5xl px-4 py-8 sm:py-12">
        <div class="mx-auto max-w-3xl text-center">
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-teal-700">Satu langkah lagi</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-900 sm:text-4xl">Pembayaran pesanan</h1>
            <p class="mt-3 text-slate-600">Pesanan <span class="font-mono font-semibold text-slate-900">{{ $order->code }}</span></p>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(300px,0.85fr)]">
            <div class="space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="order-summary-heading">
                    <h2 id="order-summary-heading" class="text-lg font-semibold text-slate-900">Ringkasan pesanan</h2>
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <div class="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $item->product_name_snapshot }}</p>
                                    <p class="mt-1 text-sm text-slate-600">{{ $item->quantity }} item</p>
                                    @if ($item->options_snapshot)
                                        <p class="mt-1 text-sm text-slate-500">{{ collect($item->options_snapshot)->map(fn ($option) => ($option['group'] ?? '').': '.($option['value'] ?? ''))->filter()->join(' · ') }}</p>
                                    @endif
                                </div>
                                <p class="shrink-0 text-sm font-medium text-slate-800">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 flex items-end justify-between gap-4 border-t border-slate-200 pt-4">
                        <div>
                            <p class="font-semibold text-slate-900">Total estimasi</p>
                            <p class="mt-1 text-xs text-slate-500">Harga final dikonfirmasi oleh admin.</p>
                        </div>
                        <p class="text-xl font-bold text-slate-900">Rp{{ number_format((int) $estimate, 0, ',', '.') }}</p>
                    </div>
                </section>

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">
                    Total ini masih estimasi. Admin akan menghubungi Anda melalui WhatsApp apabila harga final berbeda.
                </div>

                @if ($latestProof?->rejection_reason)
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900" role="alert">
                        <p class="font-semibold">Bukti sebelumnya ditolak</p>
                        <p class="mt-1">{{ $latestProof->rejection_reason }}</p>
                        <p class="mt-1">Anda dapat mengunggah bukti pembayaran yang benar.</p>
                    </div>
                @elseif ($latestProof?->isPending())
                    <div class="rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm text-teal-950" role="status">
                        Bukti pembayaran diterima, menunggu verifikasi admin.
                    </div>
                @endif
            </div>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="qris-heading">
                <h2 id="qris-heading" class="text-lg font-semibold text-slate-900">Bayar dengan QRIS</h2>
                @if ($qris)
                    <p class="mt-1 text-sm text-slate-600">{{ $qris['label'] }}</p>
                    <img src="{{ $qris['image_url'] }}" alt="Kode QRIS YOLOO Merch" class="mx-auto mt-4 max-h-[420px] w-full rounded-xl border border-slate-100 object-contain">
                    @if ($qris['instructions'])
                        <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $qris['instructions'] }}</p>
                    @else
                        <p class="mt-4 text-sm leading-6 text-slate-600">Pindai kode QRIS menggunakan aplikasi pembayaran Anda dan pastikan nama merchant YOLOO Merch sebelum membayar.</p>
                    @endif
                @else
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">
                        QRIS belum tersedia saat ini. Anda dapat memilih bayar saat pickup atau menghubungi admin.
                    </div>
                @endif

                @if ($canUpload)
                    <form action="{{ route('orders.payment.proofs.store', $order->code) }}" method="POST" enctype="multipart/form-data" class="mt-6 border-t border-slate-200 pt-5">
                        @csrf
                        <label for="proof" class="block text-sm font-medium text-slate-900">Unggah bukti pembayaran</label>
                        <p class="mt-1 text-sm text-slate-600">JPG, PNG, atau PDF. Ukuran maksimal 10 MB.</p>
                        <input id="proof" name="proof" type="file" required accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                            class="mt-3 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-teal-50 file:px-3 file:py-2 file:font-medium file:text-teal-800">
                        @error('proof')
                            <p class="mt-2 text-sm text-rose-700" role="alert">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-slate-900 px-5 py-3 font-semibold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                            Kirim bukti pembayaran
                        </button>
                    </form>
                @elseif ($latestProof?->isPending())
                    <p class="mt-5 border-t border-slate-200 pt-4 text-sm text-slate-600">Admin sedang memeriksa bukti pembayaran Anda.</p>
                @elseif (! $qris)
                    <p class="mt-5 text-sm text-slate-600">Silakan pilih bayar nanti atau saat pickup.</p>
                @endif
            </section>
        </div>

        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ route('orders.success', $order->code) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 font-semibold text-slate-800 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                Bayar nanti / saat pickup
            </a>
        </div>
    </section>
@endsection
