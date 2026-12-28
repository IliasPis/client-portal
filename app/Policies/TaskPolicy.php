<?php

namespace App\Policies;

use App\Enums\ContactRight;
use App\Enums\Permission;
use App\Models\Task;
use App\Models\User;
use App\Policies\Concerns\FollowsVisibilityScope;

class TaskPolicy
{
    use FollowsVisibilityScope;

    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageTasks) || $user->hasContactRight(ContactRight::ViewRequests);
    }

    public function view(User $user, Task $task): bool
    {
        return $user->can(Permission::ManageTasks) || $this->isListedFor($user, $task);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageTasks);
    }

    public function update(User $user, Task $task): bool
    {
        return $user->can(Permission::ManageTasks);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->can(Permission::ManageTasks);
    }
}
