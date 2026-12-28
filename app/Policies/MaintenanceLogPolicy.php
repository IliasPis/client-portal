<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/** Clients read maintenance logs only as part of a website they may open. */
class MaintenanceLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageMaintenance);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageMaintenance);
    }
}
