<?php

namespace App\Models;

use App\Enums\ContactRight;
use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\BelongsToWebsite;
use App\Models\Concerns\SortsByPriority;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'client_id', 'website_id', 'related_ticket_id', 'title', 'description', 'assigned_to_user_id',
    'priority', 'status', 'due_date', 'client_visible',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use BelongsToClient, BelongsToWebsite, HasFactory, SoftDeletes, SortsByPriority;

    /** @var array<string, mixed> */
    protected $attributes = [
        'client_visible' => false,
    ];

    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'status' => TaskStatus::class,
            'due_date' => 'date:Y-m-d',
            'client_visible' => 'boolean',
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function relatedTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'related_ticket_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /**
     * Tasks come out of requests and repeat their text, so they need the
     * same right as the requests.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $contact): void
    {
        $query->where('client_id', $contact->client_id)
            ->where('client_visible', true)
            ->when(
                ! $contact->hasContactRight(ContactRight::ViewRequests),
                fn (Builder $query) => $query->whereRaw('1 = 0'),
            );
    }
}
