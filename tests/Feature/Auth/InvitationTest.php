<?php

use App\Actions\InviteContact;
use App\Enums\ContactRight;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->client = Client::factory()->create();
    $this->admin = User::factory()->staff()->create();

    $this->invite = function (array $values = []) {
        return $this->actingAs($this->admin)->post(route('admin.contacts.store', $this->client), [
            'name' => 'Maria Example',
            'email' => 'maria@example.com',
            'contact_title' => 'owner',
            'locale' => 'el',
            'can_view_invoices' => true,
            ...$values,
        ]);
    };

    $this->accept = fn (string $token, string $password = 'my own password') => $this
        ->post(route('invitation.accept'), [
            'token' => $token,
            'email' => 'maria@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);
});

test('an invited contact chooses their own password', function () {
    ($this->invite)()->assertSessionHasNoErrors();

    $contact = User::firstWhere('email', 'maria@example.com');
    expect($contact)
        ->client_id->toBe($this->client->id)
        ->locale->toBe('el')
        ->email_verified_at->toBeNull()
        ->and($contact->isClientSide())->toBeTrue()
        ->and($contact->hasContactRight(ContactRight::ViewInvoices))->toBeTrue()
        ->and($contact->hasContactRight(ContactRight::ViewDocuments))->toBeFalse();

    $this->post(route('logout'));

    Notification::assertSentTo($contact, AccountInvitation::class, function (AccountInvitation $mail) use ($contact) {
        $this->get($mail->toMail($contact)->actionUrl)->assertOk();
        ($this->accept)($mail->token)->assertSessionHasNoErrors()->assertRedirect(route('login'));

        return true;
    });

    expect($contact->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->post(route('login'), ['email' => 'maria@example.com', 'password' => 'my own password']);
    $this->assertAuthenticatedAs($contact);
});

test('an invitation works once and for a week', function () {
    ($this->invite)();
    $contact = User::firstWhere('email', 'maria@example.com');
    $first = Notification::sent($contact, AccountInvitation::class)->first()->token;
    $this->post(route('logout'));

    $this->travel(6)->days();
    ($this->accept)($first)->assertSessionHasNoErrors();
    ($this->accept)($first, 'another password')->assertSessionHasErrors('email');

    app(InviteContact::class)->sendInvitation($contact);
    $second = Notification::sent($contact, AccountInvitation::class)->last()->token;

    $this->travel(8)->days();
    ($this->accept)($second, 'another password')->assertSessionHasErrors('email');
});

test('the link of an invitation is not a link for a password reset', function () {
    ($this->invite)();
    $contact = User::firstWhere('email', 'maria@example.com');
    $token = Notification::sent($contact, AccountInvitation::class)->first()->token;
    $this->post(route('logout'));

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $contact->email,
        'password' => 'my own password',
        'password_confirmation' => 'my own password',
    ])->assertSessionHasErrors('email');
});

test('the invitation can be sent again until the first sign-in', function () {
    ($this->invite)();
    $contact = User::firstWhere('email', 'maria@example.com');
    $again = fn () => $this->actingAs($this->admin)->post(route('admin.contacts.invite', $contact->clientContact));

    $again()->assertRedirect();
    Notification::assertSentToTimes($contact, AccountInvitation::class, 2);

    $contact->forceFill(['last_login_at' => now()])->save();
    $again()->assertConflict();
});

test('rights and access of a contact can be changed and leave a trace', function () {
    ($this->invite)();
    $contact = User::firstWhere('email', 'maria@example.com');

    $this->put(route('admin.contacts.update', $contact->clientContact), [
        'name' => 'Maria Example',
        'email' => 'maria@example.com',
        'contact_title' => 'accountant',
        'locale' => 'en',
        'can_view_documents' => true,
    ])->assertSessionHasNoErrors();
    $this->patch(route('admin.contacts.access', $contact->clientContact), ['is_active' => false]);

    $contact->refresh();
    expect($contact->is_active)->toBeFalse()
        ->and($contact->clientContact->can_view_documents)->toBeTrue()
        // Not in the form, therefore no longer granted.
        ->and($contact->clientContact->can_view_invoices)->toBeFalse()
        ->and(AuditLog::orderBy('id')->pluck('action')->all())->toBe([
            'contact.created', 'contact.rights_changed', 'contact.access_changed',
        ])
        ->and(AuditLog::where('action', 'contact.rights_changed')->sole()->actor_user_id)->toBe($this->admin->id);
});

test('an address can have only one account', function () {
    User::factory()->create(['email' => 'maria@example.com']);

    ($this->invite)()->assertSessionHasErrors('email');
    Notification::assertNothingSent();
});
