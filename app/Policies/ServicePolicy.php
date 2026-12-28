<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Service;
use App\Models\User;

/** Which prices a client gets to see is decided in Client\ServiceResource. */
class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageServices) || $user->isClientSide();
    }

    public function view(User $user, Service $service): bool
    {
        return $user->can(Permission::ManageServices)
            || ($user->isClientSide() && $user->client_id === $service->client_id);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageServices);
    }

    public function update(User $user, Service $service): bool
    {
        return $user->can(Permission::ManageServices);
    }

    public function delete(User $user, Service $service): bool
    {
        return $user->can(Permission::ManageServices);
    }
}
