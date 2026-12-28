<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use App\Models\Website;

class WebsitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageWebsites) || $user->isClientSide();
    }

    public function view(User $user, Website $website): bool
    {
        return $user->can(Permission::ManageWebsites)
            || ($user->isClientSide() && $user->client_id === $website->client_id);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageWebsites);
    }

    public function update(User $user, Website $website): bool
    {
        return $user->can(Permission::ManageWebsites);
    }

    public function delete(User $user, Website $website): bool
    {
        return $user->can(Permission::ManageWebsites);
    }
}
