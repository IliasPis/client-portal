<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\ReminderOwner;
use App\Enums\ReminderStatus;
use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\BelongsToWebsite;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'created_by_user_id', 'owner_type', 'client_id', 'website_id', 'service_id', 'title', 'description',
    'remind_at', 'priority', 'assigned_to_user_id', 'status',
])]
class Reminder extends Model
{
    use BelongsToClient, BelongsToWebsite, SoftDeletes;

    protected function casts(): array
    {
        return [
            'owner_type' => ReminderOwner::class,
            'remind_at' => 'date:Y-m-d',
            'priority' => Priority::class,
            'status' => ReminderStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /**
     * Only reminders the client's own people wrote. A staff reminder about
     * the client carries the same client_id, so the owner has to be checked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $contact): void
    {
        $query->where('client_id', $contact->client_id)->where('owner_type', ReminderOwner::Client);
    }
}
