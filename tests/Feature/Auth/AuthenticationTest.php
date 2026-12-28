<?php

use App\Models\Client;
use App\Models\User;

test('somebody with an account can sign in and out', function () {
    $user = User::factory()->staff()->create();

    $this->get(route('login'))->assertOk();
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('a wrong password and a deactivated account get the same answer', function () {
    $user = User::factory()->create();
    $deactivated = User::factory()->deactivated()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);
    $this->post(route('login'), ['email' => $deactivated->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

test('after five wrong passwords the form waits', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
    }

    // The right password does not help either.
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('deactivating an account ends a session that is already open', function () {
    $user = User::factory()->contactOf(Client::factory()->create())->create();

    // A real sign-in, because actingAs() would skip the session.
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
    $this->get(route('client.dashboard'))->assertOk();

    User::query()->whereKey($user->id)->update(['is_active' => false]);
    app('auth')->forgetGuards();

    $this->get(route('client.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', __('auth.deactivated'));
    $this->assertGuest();
});

test('there is no public sign-up', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});
