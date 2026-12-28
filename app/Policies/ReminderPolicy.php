<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Reminder;
use App\Models\User;
use App\Policies\Concerns\FollowsVisibilityScope;

class ReminderPolicy
{
    use FollowsVisibilityScope;

    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageReminders) || $user->isClientSide();
    }

    public function view(User $user, Reminder $reminder): bool
    {
        return $user->can(Permission::ManageReminders) || $this->isListedFor($user, $reminder);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageReminders) || $user->isClientSide();
    }

    /** A contact may complete or dismiss the reminders of their company. */
    public function update(User $user, Reminder $reminder): bool
    {
        return $this->view($user, $reminder);
    }

    public function delete(User $user, Reminder $reminder): bool
    {
        return $user->can(Permission::ManageReminders);
    }
}
