<?php

namespace App\Policies;

use App\Models\PaymentMethodConfiguration;
use App\Models\User;

class PaymentMethodConfigurationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(\App\Models\Role::ADMIN, \App\Models\Role::OWNER);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PaymentMethodConfiguration $paymentMethodConfiguration): bool
    {
        return $user->hasRole(\App\Models\Role::ADMIN, \App\Models\Role::OWNER);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, PaymentMethodConfiguration $paymentMethodConfiguration): bool
    {
        return $user->isOwner();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PaymentMethodConfiguration $paymentMethodConfiguration): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, PaymentMethodConfiguration $paymentMethodConfiguration): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, PaymentMethodConfiguration $paymentMethodConfiguration): bool
    {
        return false;
    }
}
