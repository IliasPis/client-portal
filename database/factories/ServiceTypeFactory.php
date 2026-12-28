<?php

namespace Database\Factories;

use App\Enums\ServiceCategory;
use App\Models\ServiceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceType> */
class ServiceTypeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'category' => ServiceCategory::Other,
        ];
    }
}
