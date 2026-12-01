<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\Role;
use App\Models\User;

/**
 * PRD-05 FIN - Order & request.
 * Owner dan Admin yang lolos middleware auth + active dapat mengelola order.
 * Penghapusan permanen transaksi dinonaktifkan agar histori keuangan tetap utuh.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::OWNER);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->hasRole(Role::ADMIN, Role::OWNER);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::OWNER);
    }

    /** Ubah status pengerjaan (kecuali pembatalan). */
    public function update(User $user, Order $order): bool
    {
        return $user->hasRole(Role::ADMIN, Role::OWNER);
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    public function restore(User $user, Order $order): bool
    {
        return false;
    }

    public function forceDelete(User $user, Order $order): bool
    {
        return false;
    }
}
