<?php

use App\Models\AuditLog;
use App\Models\User;

test('an account for the team is created on the command line', function () {
    $this->artisan('portal:staff')
        ->expectsQuestion('Name', 'Alex Rivers')
        ->expectsQuestion('Email', 'alex@example.com')
        ->expectsQuestion('Role', 'super_admin')
        ->expectsQuestion('Password', 'a long password')
        ->assertSuccessful();

    $user = User::sole();
    expect($user->isStaff())->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->getRoleNames()->all())->toBe(['super_admin'])
        ->and(AuditLog::sole()->new_value)->toBe(['role' => 'super_admin']);

    $this->post(route('login'), ['email' => 'alex@example.com', 'password' => 'a long password']);
    $this->assertAuthenticatedAs($user);
});
