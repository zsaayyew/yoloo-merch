{{--
    PAGE-FIN-004 - Section 'status-toggle' (Detail Pelanggan)
    Domain  : PRD-05 FIN - Sales, Transaction & Finance (Zhaqtiawan)
    Catatan : Partial. Dipakai dengan: @include('admin.customers.sections.status-toggle', ['customer' => $customer])
              Pelanggan tidak dihapus, hanya dinonaktifkan (FIN-BR-009).
    Status  : diimplementasikan (FIN-FR-011).
--}}
<section class="rounded-xl border border-gray-200 bg-white p-4">
    <h2 class="text-base font-semibold text-gray-900">Status Pelanggan</h2>

    <p class="mt-1 text-sm text-gray-600">
        Status saat ini:
        @if ($customer->is_active)
            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Aktif</span>
        @else
            <span class="rounded-full bg-gray-200 px-2 py-0.5 text-xs font-medium text-gray-700">Nonaktif</span>
        @endif
    </p>

    <p class="mt-2 text-sm text-gray-500">
        @if ($customer->is_active)
            Pelanggan nonaktif tidak dapat dipakai untuk transaksi manual baru. Riwayat order dan pembayarannya tetap tersimpan.
        @else
            Pelanggan ini tidak dapat dipakai untuk transaksi manual baru sampai diaktifkan kembali.
        @endif
    </p>

    <form method="POST" action="{{ route('admin.customers.status.update', $customer) }}" class="mt-3">
        @csrf
        @method('PATCH')
        <button type="submit"
            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50"
            @if ($customer->is_active) onclick="return confirm('Nonaktifkan pelanggan ini?')" @endif>
            {{ $customer->is_active ? 'Nonaktifkan Pelanggan' : 'Aktifkan Kembali' }}
        </button>
    </form>
</section>
