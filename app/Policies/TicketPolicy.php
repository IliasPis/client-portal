<?php

namespace App\Policies;

use App\Enums\ContactRight;
use App\Enums\Permission;
use App\Models\Ticket;
use App\Models\User;
use App\Policies\Concerns\FollowsVisibilityScope;

class TicketPolicy
{
    use FollowsVisibilityScope;

    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageTickets) || $user->isClientSide();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->can(Permission::ManageTickets) || $this->isListedFor($user, $ticket);
    }

    /** Requests are opened by clients. The team answers them. */
    public function create(User $user): bool
    {
        return $user->hasContactRight(ContactRight::CreateRequests);
    }

    /** Whoever can read a request can also write in it. */
    public function reply(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    /** Status, priority and assignment stay with the team. */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->can(Permission::ManageTickets);
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->can(Permission::ManageTickets);
    }
}
