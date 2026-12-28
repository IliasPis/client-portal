<?php

namespace App\Models;

use App\Enums\ContactRight;
use App\Models\Concerns\BelongsToClient;
use App\Support\EventText;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a client's timeline. The staff page and the client dashboard
 * read the same table; client_visible and the rights of the contact decide
 * what the client gets.
 */
#[Fillable(['client_id', 'website_id', 'actor_user_id', 'action', 'params', 'client_visible', 'entity_type', 'entity_id'])]
#[Hidden(['params'])]
#[Appends(['description'])]
class ActivityLog extends Model
{
    use BelongsToClient;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'client_visible' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /** @return Attribute<string, never> */
    protected function description(): Attribute
    {
        return Attribute::get(fn (): string => EventText::activity($this->action, $this->params ?? []));
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function visibleTo(Builder $query, User $contact): void
    {
        $query->where('client_id', $contact->client_id)->where('client_visible', true);

        foreach (['ticket', 'task', 'invoice', 'document'] as $topic) {
            if (! $contact->hasContactRight(ContactRight::forEvent($topic))) {
                $query->whereNotLike('action', "{$topic}.%");
            }
        }
    }
}
