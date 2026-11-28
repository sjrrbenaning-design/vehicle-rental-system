<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VehicleCategory;

class VehicleCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }

    public function view(User $user, VehicleCategory $vehicleCategory): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    public function update(User $user, VehicleCategory $vehicleCategory): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    public function delete(User $user, VehicleCategory $vehicleCategory): bool
    {
        return $user->isActive() && $user->isAdmin();
    }
}
