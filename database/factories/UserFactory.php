<?php

namespace Database\Factories;

use App\Enums\ContactRight;
use App\Enums\Role;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    private static ?string $password = null;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => self::$password ??= Hash::make('password'),
            'locale' => 'en',
            'client_id' => null,
            'notification_preferences' => null,
            'last_login_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }

    public function deactivated(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function staff(Role $role = Role::Staff): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role));
    }

    /** A person of the given client who holds exactly the given rights. */
    public function contactOf(Client $client, ContactRight ...$rights): static
    {
        return $this
            ->state(['client_id' => $client->id])
            ->afterCreating(function (User $user) use ($rights): void {
                $user->assignRole(Role::Client);
                $user->clientContact()->create([
                    'client_id' => $user->client_id,
                    ...array_fill_keys(array_column($rights, 'value'), true),
                ]);
            });
    }
}
