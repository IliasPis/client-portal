<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * A contact may open exactly the records they would also find in a list.
 * Both questions are answered by the visibleTo() scope of the model, so
 * there is one rule per model and not one for lists and one for pages.
 */
trait FollowsVisibilityScope
{
    protected function isListedFor(User $contact, Model $record): bool
    {
        // Without global scopes, because a record the team removed only from
        // its own lists stays available to the client.
        return $contact->isClientSide()
            && $record->newQueryWithoutScopes()->whereKey($record->getKey())->visibleTo($contact)->exists();
    }
}
