<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->user = User::factory()->create();
});

test('a new password can be chosen with the link from the email', function () {
    $this->post(route('password.email'), ['email' => $this->user->email]);

    Notification::assertSentTo($this->user, ResetPassword::class, function (ResetPassword $mail) {
        $this->get(route('password.reset', ['token' => $mail->token, 'email' => $this->user->email]))->assertOk();

        $this->post(route('password.store'), [
            'token' => $mail->token,
            'email' => $this->user->email,
            'password' => 'a new password',
            'password_confirmation' => 'a new password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        return true;
    });

    expect(Hash::check('a new password', $this->user->fresh()->password))->toBeTrue();
});

test('the form does not reveal which addresses have an account', function () {
    $known = $this->post(route('password.email'), ['email' => $this->user->email]);
    $unknown = $this->post(route('password.email'), ['email' => 'nobody@example.com']);

    foreach ([$known, $unknown] as $response) {
        $response->assertSessionHasNoErrors()->assertSessionHas('status', __('passwords.sent'));
    }

    Notification::assertCount(1);
});

test('a wrong link and an unknown address get the same answer', function () {
    foreach ([$this->user->email, 'nobody@example.com'] as $email) {
        $this->post(route('password.store'), [
            'token' => 'wrong',
            'email' => $email,
            'password' => 'a new password',
            'password_confirmation' => 'a new password',
        ])->assertSessionHasErrors(['email' => __('passwords.token')]);
    }
});
