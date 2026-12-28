<?php

namespace App\Policies;

use App\Enums\ContactRight;
use App\Enums\Permission;
use App\Models\Document;
use App\Models\User;
use App\Policies\Concerns\FollowsVisibilityScope;

class DocumentPolicy
{
    use FollowsVisibilityScope;

    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageDocuments) || $user->hasContactRight(ContactRight::ViewDocuments);
    }

    public function view(User $user, Document $document): bool
    {
        return $user->can(Permission::ManageDocuments) || $this->isListedFor($user, $document);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageDocuments);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can(Permission::ManageDocuments);
    }
}
