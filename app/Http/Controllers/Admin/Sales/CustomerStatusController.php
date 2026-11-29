<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;

/**
 * PRD-05 FIN - Nonaktifkan atau aktifkan kembali pelanggan (FIN-FR-011, PAGE-FIN-004).
 * Pelanggan tidak pernah dihapus (FIN-BR-009), hanya dinonaktifkan. Pelanggan nonaktif tidak bisa
 * dipakai untuk transaksi manual baru; riwayat order dan pembayarannya tetap tersimpan.
 * Akses: Admin dan Owner (sudah dijaga middleware auth + active pada route).
 */
class CustomerStatusController extends Controller
{
    public function update(Customer $customer): RedirectResponse
    {
        $customer->update(['is_active' => ! $customer->is_active]);

        $message = $customer->is_active
            ? 'Pelanggan "'.$customer->name.'" diaktifkan kembali.'
            : 'Pelanggan "'.$customer->name.'" dinonaktifkan. Riwayat transaksinya tetap tersimpan.';

        return redirect()
            ->route('admin.customers.show', $customer)
            ->with('success', $message);
    }
}
