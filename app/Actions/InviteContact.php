<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Opens an account for a person of a client. The team never sets or sees a
 * password: the person gets a link by email and chooses one.
 */
class InviteContact
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{name: string, email: string, locale: string}  $account
     * @param  array<string, mixed>  $contact
     */
    public function handle(Client $client, array $account, array $contact): ClientContact
    {
        return DB::transaction(function () use ($client, $account, $contact): ClientContact {
            $user = $client->users()->create([
                ...$account,
                // Random and never shown, so the account cannot be used
                // before the invitation has been accepted.
                'password' => Str::random(64),
            ]);
            $user->assignRole(Role::Client);

            $record = $client->contacts()->create([...$contact, 'user_id' => $user->id]);

            $this->audit->record('contact.created', $record, $user->email, new: $record->rights());
            $this->sendInvitation($user);

            return $record;
        });
    }

    public function sendInvitation(User $user): void
    {
        $user->notify(new AccountInvitation(Password::broker('invitations')->createToken($user)));
    }
}
