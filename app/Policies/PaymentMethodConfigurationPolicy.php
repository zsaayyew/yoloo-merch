<?php

namespace App\Policies;

use App\Models\PaymentMethodConfiguration;
use App\Models\User;

/**
 * PRD-05 FIN - Pengaturan pembayaran (FIN-FR-020).
 * Owner dan Admin boleh melihat; hanya Owner yang boleh mengubah.
 */
class PaymentMethodConfigurationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PaymentMethodConfiguration $configuration): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PaymentMethodConfiguration $configuration): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, PaymentMethodConfiguration $configuration): bool
    {
        return false;
    }
}
