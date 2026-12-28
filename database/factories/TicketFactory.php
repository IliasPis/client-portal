<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
class TicketFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'priority' => Priority::Normal,
            'status' => TicketStatus::New,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'created_by_user_id' => User::factory(),
        ];
    }
}
