<?php

namespace Database\Factories;

use App\Enums\WebsiteStatus;
use App\Models\Client;
use App\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Website> */
class WebsiteFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $domain = fake()->unique()->domainWord().'.example';

        return [
            'client_id' => Client::factory(),
            'name' => fake()->company(),
            'domain' => $domain,
            'production_url' => "https://{$domain}",
            'cms' => 'WordPress',
            'status' => WebsiteStatus::Active,
        ];
    }
}
