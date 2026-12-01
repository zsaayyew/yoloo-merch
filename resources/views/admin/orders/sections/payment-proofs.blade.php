<section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="payment-proofs-heading">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="payment-proofs-heading" class="text-lg font-semibold text-gray-900">Bukti pembayaran pelanggan</h2>
            <p class="mt-1 text-sm text-gray-600">Verifikasi nominal pada bukti sebelum mencatat pembayaran ke FIN.</p>
        </div>
        <span class="rounded-full bg-teal-50 px-3 py-1 text-sm font-medium text-teal-900">{{ $paymentProofs->count() }} bukti</span>
    </div>

    @if ($paymentProofs->isEmpty())
        <p class="mt-4 rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600">Pelanggan belum mengirim bukti pembayaran.</p>
    @else
        <div class="mt-4 space-y-4">
            @foreach ($paymentProofs as $proof)
                <article class="rounded-lg border border-gray-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-medium text-gray-900">{{ $proof->original_name }}</p>
                            <p class="mt-1 text-sm text-gray-600">
                                Dikirim {{ $proof->submitted_at->format('d/m/Y H:i') }}
                                · {{ number_format($proof->size_bytes / 1024, 0, ',', '.') }} KB
                            </p>
                        </div>
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-amber-100 text-amber-900' => $proof->isPending(),
                            'bg-green-100 text-green-900' => $proof->payment_id !== null,
                            'bg-rose-100 text-rose-900' => $proof->rejection_reason !== null,
                        ])>{{ $proof->statusLabel() }}</span>
                    </div>

                    <a href="{{ route('admin.orders.payment-proofs.download', [$order, $proof]) }}"
                        class="mt-3 inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">
                        Unduh bukti
                    </a>

                    @if ($proof->rejection_reason)
                        <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-900">Alasan penolakan: {{ $proof->rejection_reason }}</p>
                    @elseif ($proof->payment_id)
                        <p class="mt-3 text-sm text-gray-600">
                            Pembayaran {{ $proof->payment?->payment_date?->format('d/m/Y') }}
                            · Rp{{ number_format((int) $proof->payment?->amount, 0, ',', '.') }}
                            @if ($proof->reviewedBy) · Ditinjau {{ $proof->reviewedBy->name }} @endif
                        </p>
                    @endif

                    @if ($proof->isPending())
                        <div class="mt-4 grid gap-4 border-t border-gray-100 pt-4 lg:grid-cols-2">
                            <form action="{{ route('admin.orders.payment-proofs.verify', [$order, $proof]) }}" method="POST" class="space-y-3">
                                @csrf
                                <h3 class="font-semibold text-gray-900">Verifikasi dan catat pembayaran</h3>
                                <div>
                                    <label for="amount-{{ $proof->id }}" class="block text-sm font-medium text-gray-700">Nominal pada bukti</label>
                                    <input id="amount-{{ $proof->id }}" name="amount" type="number" min="1" step="1" required
                                        value="{{ old('amount', $ledger['remaining'] ?? $order->total) }}"
                                        class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                                    @error('amount')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="payment-date-{{ $proof->id }}" class="block text-sm font-medium text-gray-700">Tanggal bayar</label>
                                        <input id="payment-date-{{ $proof->id }}" name="payment_date" type="date" required value="{{ old('payment_date', now()->toDateString()) }}"
                                            class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                                    </div>
                                    <div>
                                        <label for="reference-{{ $proof->id }}" class="block text-sm font-medium text-gray-700">Referensi (opsional)</label>
                                        <input id="reference-{{ $proof->id }}" name="reference" type="text" maxlength="100" value="{{ old('reference') }}"
                                            class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                                    </div>
                                </div>
                                <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Verifikasi pembayaran</button>
                            </form>

                            <form action="{{ route('admin.orders.payment-proofs.reject', [$order, $proof]) }}" method="POST" class="space-y-3">
                                @csrf
                                <h3 class="font-semibold text-gray-900">Tolak bukti</h3>
                                <div>
                                    <label for="reason-{{ $proof->id }}" class="block text-sm font-medium text-gray-700">Alasan penolakan</label>
                                    <textarea id="reason-{{ $proof->id }}" name="reason" rows="3" minlength="5" maxlength="500" required
                                        class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-rose-500 focus:ring-rose-500">{{ old('reason') }}</textarea>
                                    @error('reason')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                                </div>
                                <button type="submit" class="rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-50">Tolak bukti</button>
                            </form>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</section>
