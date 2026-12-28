<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('changing the password needs the current one', function () {
    $user = User::factory()->create();
    $change = fn (string $current) => $this->actingAs($user)->put(route('password.update'), [
        'current_password' => $current,
        'password' => 'a new password',
        'password_confirmation' => 'a new password',
    ]);

    $change('wrong')->assertSessionHasErrors('current_password');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

    $change('password')->assertSessionHasNoErrors();
    expect(Hash::check('a new password', $user->fresh()->password))->toBeTrue();
});
