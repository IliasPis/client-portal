<?php

namespace Database\Factories;

use App\Enums\ClientStatus;
use App\Enums\Priority;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Client> */
class ClientFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_name' => fake()->unique()->company(),
            'contact_name' => fake()->name(),
            'vat_number' => fake()->unique()->numerify('EL#########'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'status' => ClientStatus::Active,
            'priority' => Priority::Normal,
            'start_date' => fake()->dateTimeBetween('-2 years'),
        ];
    }
}
