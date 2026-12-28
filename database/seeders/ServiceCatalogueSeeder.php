<?php

namespace Database\Seeders;

use App\Enums\ServiceCategory;
use App\Models\ServiceType;
use App\Models\TicketCategory;
use Illuminate\Database\Seeder;

/**
 * What the business sells, and what a client can ask for once they have it.
 * Categories with "creates_task" stand for work: a request in one of them
 * opens a task for the team at once.
 *
 * Running it again adds what is missing and leaves the changes made under
 * Settings alone.
 */
class ServiceCatalogueSeeder extends Seeder
{
    private const QUESTION = 'General question';

    public function run(): void
    {
        $this->addCategories(null, questions: [self::QUESTION, 'Payment or invoice', 'Something else']);

        foreach ($this->plans() as $name => $work) {
            $this->addCategories($this->type($name, ServiceCategory::Maintenance), $work, [self::QUESTION]);
        }

        $this->type('Web hosting', ServiceCategory::Hosting);
        $this->type('Domain name', ServiceCategory::Domain);
        $this->type('Plugin license', ServiceCategory::License);
    }

    /** @return array<string, list<string>> */
    private function plans(): array
    {
        return [
            'WordPress care plan' => [
                'Core, plugin or theme update',
                'Something does not work',
                'New feature or new content',
                'Security problem',
                'Speed and performance',
                'Backup and restore',
            ],
            'Online store care plan' => [
                'Checkout or payment problem',
                'Shipping problem',
                'Products and categories',
                'Payment, courier or ERP connection',
                'Something does not work',
                'Speed and performance',
            ],
            'Wholesale store care plan' => [
                'Wholesale accounts',
                'Prices per customer',
                'Minimum order quantities',
                'Approval of a customer account',
                'ERP or ordering connection',
            ],
        ];
    }

    private function type(string $name, ServiceCategory $category): ServiceType
    {
        return ServiceType::query()->firstOrCreate(['name' => $name, 'category' => $category]);
    }

    /**
     * @param  list<string>  $work
     * @param  list<string>  $questions
     */
    private function addCategories(?ServiceType $type, array $work = [], array $questions = []): void
    {
        foreach ([...$work, ...$questions] as $position => $name) {
            TicketCategory::query()->firstOrCreate(
                ['service_type_id' => $type?->id, 'name' => $name],
                ['creates_task' => in_array($name, $work, true), 'is_active' => true, 'sort_order' => $position],
            );
        }
    }
}
