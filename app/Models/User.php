<?php

namespace App\Models;

use App\Enums\ContactRight;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'locale', 'client_id', 'is_active', 'notification_preferences'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'locale' => 'en',
        'is_active' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notification_preferences' => 'array',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /** @return HasOne<ClientContact, $this> */
    public function clientContact(): HasOne
    {
        return $this->hasOne(ClientContact::class);
    }

    public function isStaff(): bool
    {
        return $this->client_id === null && $this->hasAnyRole(Role::staffSide());
    }

    public function isClientSide(): bool
    {
        return $this->client_id !== null && $this->hasRole(Role::Client);
    }

    /**
     * No contact record means no rights: access is granted explicitly or
     * not at all.
     */
    public function hasContactRight(ContactRight $right): bool
    {
        return $this->isClientSide() && (bool) $this->clientContact?->allows($right);
    }

    /**
     * Whether an event may reach this user at all, by email or in the app.
     */
    public function mayReceive(string $event): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $right = ContactRight::forEvent($event);

        return $right === null || $this->isStaff() || $this->hasContactRight($right);
    }

    /**
     * Clients choose which topics they also want by email. A topic that was
     * never switched off counts as wanted. Staff always receive the email.
     */
    public function wantsEmailAbout(string $topic): bool
    {
        return $this->client_id === null || (bool) ($this->notification_preferences[$topic] ?? true);
    }

    /** The language of every notification and email to this user. */
    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function activeStaff(Builder $query): void
    {
        $query->whereNull('client_id')->where('is_active', true)->role(Role::staffSide());
    }
}
