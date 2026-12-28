<?php

namespace App\Policies;

use App\Enums\ContactRight;
use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\FollowsVisibilityScope;

class InvoicePolicy
{
    use FollowsVisibilityScope;

    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageInvoices) || $user->hasContactRight(ContactRight::ViewInvoices);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can(Permission::ManageInvoices) || $this->isListedFor($user, $invoice);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageInvoices);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can(Permission::ManageInvoices);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->can(Permission::ManageInvoices);
    }
}
