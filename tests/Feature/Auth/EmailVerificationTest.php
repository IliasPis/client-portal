<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->user = User::factory()->staff()->unverified()->create();
    $this->link = fn (string $email) => URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $this->user->id,
        'hash' => sha1($email),
    ]);
});

test('without a confirmed address only the profile opens', function () {
    $this->actingAs($this->user)->get(route('admin.dashboard'))->assertRedirect(route('verification.notice'));
    $this->actingAs($this->user)->get(route('verification.notice'))->assertOk();
    $this->actingAs($this->user)->get(route('profile.edit'))->assertOk();
});

test('the link from the email confirms the address', function () {
    $this->actingAs($this->user)
        ->get(($this->link)($this->user->email))
        ->assertRedirect(route('dashboard', absolute: false));

    expect($this->user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('a link for another address does not', function () {
    $this->actingAs($this->user)->get(($this->link)('other@example.com'))->assertForbidden();

    expect($this->user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the email can be sent again', function () {
    Notification::fake();

    $this->actingAs($this->user)->post(route('verification.send'))->assertSessionHas('status');

    Notification::assertSentTo($this->user, VerifyEmail::class);
});
