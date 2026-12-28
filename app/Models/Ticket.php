<?php

namespace App\Models;

use App\Enums\ContactRight;
use App\Enums\Priority;
use App\Enums\TicketMessageType;
use App\Enums\TicketStatus;
use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\BelongsToWebsite;
use App\Models\Concerns\SortsByPriority;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Called a "request" everywhere a client can read it. */
#[Fillable([
    'client_id', 'website_id', 'service_id', 'ticket_category_id', 'priority', 'status', 'title',
    'description', 'url', 'created_by_user_id', 'assigned_to_user_id', 'first_response_at', 'resolved_at',
    'closed_at',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use BelongsToClient, BelongsToWebsite, HasFactory, SoftDeletes, SortsByPriority;

    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'status' => TicketStatus::class,
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    /** @return BelongsTo<TicketCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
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

    /** @return HasMany<TicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * The conversation as the client sees it. Client pages load this
     * relation and never the full one.
     *
     * @return HasMany<TicketMessage, $this>
     */
    public function visibleMessages(): HasMany
    {
        return $this->messages()->where('message_type', '!=', TicketMessageType::InternalNote);
    }

    /**
     * Without the right to see the requests of the company, a contact still
     * sees the ones they opened.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $contact): void
    {
        $query->where('client_id', $contact->client_id)
            ->when(
                ! $contact->hasContactRight(ContactRight::ViewRequests),
                fn (Builder $query) => $query->where('created_by_user_id', $contact->id),
            );
    }
}
