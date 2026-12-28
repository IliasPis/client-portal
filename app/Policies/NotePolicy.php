<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Note;
use App\Models\User;
use App\Policies\Concerns\FollowsVisibilityScope;

class NotePolicy
{
    use FollowsVisibilityScope;

    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageNotes) || $user->isClientSide();
    }

    public function view(User $user, Note $note): bool
    {
        return $user->can(Permission::ManageNotes) || $this->isListedFor($user, $note);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageNotes) || $user->isClientSide();
    }
}
