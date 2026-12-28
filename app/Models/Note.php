<?php

namespace App\Models;

use App\Enums\NoteVisibility;
use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\BelongsToWebsite;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['client_id', 'website_id', 'service_id', 'ticket_id', 'author_user_id', 'visibility', 'body'])]
class Note extends Model
{
    use BelongsToClient, BelongsToWebsite;

    protected function casts(): array
    {
        return ['visibility' => NoteVisibility::class];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function visibleTo(Builder $query, User $contact): void
    {
        $query->where('client_id', $contact->client_id)->where('visibility', NoteVisibility::Shared);
    }
}
