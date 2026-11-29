<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

/**
 * PRD-05 FIN - Pengeluaran (FIN-FR-012).
 * Owner dan Admin boleh melihat, menambah, dan mengubah; hanya Owner yang boleh menghapus.
 */
class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Expense $expense): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Expense $expense): bool
    {
        return true;
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->isOwner();
    }
}
