<?php

namespace App\Policies;

use App\Models\ExpenseCategory;
use App\Models\User;

/** PRD-05 FIN - Kategori pengeluaran. Owner dan Admin boleh mengelola; tidak ada penghapusan. */
class ExpenseCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ExpenseCategory $category): bool
    {
        return true;
    }

    public function delete(User $user, ExpenseCategory $category): bool
    {
        return false;
    }
}
