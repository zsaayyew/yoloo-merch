{{--
    Pengaturan QRIS (FIN-FR-020)
    Domain  : PRD-05 FIN - Sales, Transaction & Finance (Zhaqtiawan)
    Catatan : Route /admin/payment-settings. Owner dapat mengubah; Admin hanya melihat.
    Status  : diimplementasikan.
--}}
@extends('layouts.admin')

@section('title', 'Pengaturan QRIS')

@section('content')
    <div class="mb-4">
        <h1 class="text-xl font-semibold text-gray-900">Pengaturan Pembayaran QRIS</h1>
        <p class="text-sm text-gray-500">
            {{ $canEdit ? 'Atur gambar dan keterangan QRIS yang ditampilkan ke pelanggan.' : 'Hanya Owner yang dapat mengubah pengaturan ini.' }}
        </p>
    </div>

    @if (session('success'))
        <p class="mb-4 rounded-lg bg-green-50 px-4 py-2 text-sm text-green-800" role="status">{{ session('success') }}</p>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-800" role="alert">
            Pengaturan belum tersimpan. Periksa isian yang bertanda merah.
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <section class="rounded-xl border border-gray-200 bg-white p-6 lg:col-span-2">
            @if ($canEdit)
                <form method="POST" action="{{ route('admin.payment-settings.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" id="is_active" name="is_active" value="1"
                            @checked(old('is_active', $config->is_active)) class="rounded border-gray-300">
                        <label for="is_active" class="text-sm font-medium text-gray-700">Aktifkan pembayaran QRIS</label>
                    </div>

                    <div>
                        <label for="label" class="mb-1 block text-sm font-medium text-gray-700">Nama tampilan <span class="text-red-600">*</span></label>
                        <input type="text" id="label" name="label" value="{{ old('label', $config->label) }}" required maxlength="50"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        @error('label') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="account_name" class="mb-1 block text-sm font-medium text-gray-700">Nama merchant / penerima</label>
                        <input type="text" id="account_name" name="account_name" value="{{ old('account_name', $config->account_name) }}" maxlength="100"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        @error('account_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="account_identifier" class="mb-1 block text-sm font-medium text-gray-700">NMID / nomor rekening (opsional)</label>
                        <input type="text" id="account_identifier" name="account_identifier" value="{{ old('account_identifier', $config->account_identifier) }}" maxlength="100"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        @error('account_identifier') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="qr_image" class="mb-1 block text-sm font-medium text-gray-700">Gambar QRIS</label>
                        <input type="file" id="qr_image" name="qr_image" accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-gray-700">
                        <p class="mt-1 text-xs text-gray-500">JPG, PNG, atau WEBP, maksimal 2 MB. Mengunggah gambar baru akan mengganti yang lama.</p>
                        @error('qr_image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                        @if ($config->qr_image_path)
                            <div class="mt-2 flex items-center gap-2">
                                <input type="hidden" name="remove_image" value="0">
                                <input type="checkbox" id="remove_image" name="remove_image" value="1" @checked(old('remove_image')) class="rounded border-gray-300">
                                <label for="remove_image" class="text-sm text-gray-700">Hapus gambar yang ada</label>
                            </div>
                        @endif
                    </div>

                    <div>
                        <label for="instructions" class="mb-1 block text-sm font-medium text-gray-700">Petunjuk pembayaran</label>
                        <textarea id="instructions" name="instructions" rows="4" maxlength="2000"
                            placeholder="Contoh: Scan QR, masukkan nominal sesuai tagihan, lalu kirim bukti bayar lewat WhatsApp."
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('instructions', $config->instructions) }}</textarea>
                        @error('instructions') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700">Simpan Pengaturan</button>
                </form>
            @else
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500">Status</dt>
                        <dd class="font-medium text-gray-900">{{ $config->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Nama tampilan</dt>
                        <dd class="font-medium text-gray-900">{{ $config->label }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Nama merchant / penerima</dt>
                        <dd class="font-medium text-gray-900">{{ $config->account_name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">NMID / nomor rekening</dt>
                        <dd class="font-medium text-gray-900">{{ $config->account_identifier ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Petunjuk pembayaran</dt>
                        <dd class="whitespace-pre-line text-gray-900">{{ $config->instructions ?? '-' }}</dd>
                    </div>
                </dl>

                <p class="mt-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">
                    Anda masuk sebagai Admin, jadi hanya dapat melihat. Hubungi Owner untuk mengubah pengaturan.
                </p>
            @endif

            <p class="mt-4 text-xs text-gray-500">
                @if ($config->updated_at && $config->updatedBy)
                    Terakhir diubah oleh {{ $config->updatedBy->name }} pada {{ $config->updated_at->format('d/m/Y H:i') }}.
                @else
                    Belum pernah diubah.
                @endif
            </p>
        </section>

        <aside class="rounded-xl border border-gray-200 bg-white p-6">
            <h2 class="mb-3 text-sm font-semibold uppercase text-gray-500">Gambar QRIS saat ini</h2>

            @if ($config->qrImageUrl())
                <img src="{{ $config->qrImageUrl() }}" alt="Gambar QRIS {{ $config->account_name }}" class="mx-auto max-h-80 rounded-lg border border-gray-200">
            @else
                <p class="rounded-lg bg-gray-50 px-3 py-10 text-center text-sm text-gray-500">Belum ada gambar QRIS.</p>
            @endif
        </aside>
    </div>
@endsection
