<?php

namespace Database\Factories;

use App\Enums\BillingCycle;
use App\Enums\ServiceStatus;
use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'service_type_id' => ServiceType::factory(),
            'name' => fake()->words(2, true),
            'provider' => fake()->company(),
            'start_date' => today()->subMonths(6),
            'expiration_date' => today()->addMonths(6),
            'billing_cycle' => BillingCycle::Yearly,
            'internal_cost' => 40,
            'client_price' => 120,
            'auto_renewal' => true,
            'status' => ServiceStatus::Active,
        ];
    }
}
