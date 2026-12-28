<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'invoice_number' => fake()->unique()->numerify('INV-####'),
            'issue_date' => today()->subWeek(),
            'due_date' => today()->addWeeks(3),
            'subtotal' => 100,
            'vat_amount' => 24,
            'total' => 124,
            'status' => InvoiceStatus::Sent,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => InvoiceStatus::Draft]);
    }
}
