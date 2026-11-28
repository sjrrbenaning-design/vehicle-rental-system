<?php

namespace App\Policies;

use App\Models\RentalContract;
use App\Models\User;

class RentalContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }

    public function view(User $user, RentalContract $rentalContract): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }

    public function checkout(User $user, RentalContract $rentalContract): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }

    public function cancel(User $user, RentalContract $rentalContract): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }

    public function processReturn(User $user, RentalContract $rentalContract): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }

    public function recordPayment(User $user, RentalContract $rentalContract): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }
}
