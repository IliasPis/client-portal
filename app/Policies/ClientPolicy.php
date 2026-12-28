<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Client;
use App\Models\User;

/** Clients are records of the team. A client never sees one, not even their own. */
class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ViewClients);
    }

    public function view(User $user, Client $client): bool
    {
        return $user->can(Permission::ViewClients);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageClients);
    }

    public function update(User $user, Client $client): bool
    {
        return $user->can(Permission::ManageClients);
    }

    public function delete(User $user, Client $client): bool
    {
        return $user->can(Permission::ManageClients);
    }
}
