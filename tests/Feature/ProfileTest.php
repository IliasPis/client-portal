<?php

use App\Enums\ContactRight;
use App\Models\Client;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('a new address has to be confirmed again', function () {
    Notification::fake();
    $user = User::factory()->staff()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'New Name', 'email' => 'new@example.com'])
        ->assertSessionHasNoErrors();

    expect($user->fresh())->name->toBe('New Name')->email->toBe('new@example.com')->email_verified_at->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('a new name alone changes nothing about the address', function () {
    Notification::fake();
    $user = User::factory()->staff()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'New Name', 'email' => $user->email]);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Notification::assertNothingSent();
});

test('a contact chooses topics for email, among those they may see', function () {
    $contact = User::factory()->contactOf(Client::factory()->create(), ContactRight::ViewInvoices)->create();

    $topics = $this->actingAs($contact)->get(route('profile.edit'))->inertiaProps('emailTopics');
    expect($topics)->toHaveKeys(['ticket', 'invoice', 'note', 'maintenance'])->not->toHaveKeys(['document', 'task']);

    $this->patch(route('profile.emailTopics'), ['maintenance' => false, 'something' => true])->assertSessionHasNoErrors();

    expect($contact->fresh())
        ->wantsEmailAbout('maintenance')->toBeFalse()
        ->wantsEmailAbout('invoice')->toBeTrue()
        ->notification_preferences->not->toHaveKey('something');
});

test('the language is kept in the account', function () {
    $user = User::factory()->staff()->create();

    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'el']);
    expect($user->fresh()->locale)->toBe('el');

    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
});

test('guests get the language of their browser until they choose one', function () {
    $this->get(route('login'), ['Accept-Language' => 'el-GR,el;q=0.9,en;q=0.5'])
        ->assertInertia(fn ($page) => $page->where('locale', 'el'));
    $this->get(route('login'), ['Accept-Language' => 'fr'])
        ->assertInertia(fn ($page) => $page->where('locale', 'en'));

    $this->post(route('locale.update'), ['locale' => 'el']);
    $this->get(route('login'), ['Accept-Language' => 'en'])
        ->assertInertia(fn ($page) => $page->where('locale', 'el'));
});
