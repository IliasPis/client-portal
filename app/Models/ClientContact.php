<?php

namespace App\Models;

use App\Enums\ContactRight;
use App\Enums\ContactTitle;
use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Connects a user to their client and carries what this person may see and
 * do there, see App\Enums\ContactRight.
 */
#[Fillable([
    'client_id', 'user_id', 'contact_title', 'is_primary', 'can_view_billing', 'can_view_invoices',
    'can_view_requests', 'can_view_documents', 'can_create_requests',
])]
class ClientContact extends Model
{
    use BelongsToClient;

    protected function casts(): array
    {
        return [
            'contact_title' => ContactTitle::class,
            'is_primary' => 'boolean',
            ...array_fill_keys(ContactRight::columns(), 'boolean'),
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function allows(ContactRight $right): bool
    {
        return (bool) $this->getAttribute($right->value);
    }

    /** @return array<string, bool> */
    public function rights(): array
    {
        return $this->only(ContactRight::columns());
    }
}
