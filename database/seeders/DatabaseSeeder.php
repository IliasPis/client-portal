<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Roles and the service catalogue are needed everywhere and can be run
     * again after an update. The demo company exists only on a developer's
     * machine.
     */
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, ServiceCatalogueSeeder::class]);

        if (app()->isLocal()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
