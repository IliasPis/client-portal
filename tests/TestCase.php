<?php

namespace Tests;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Every test starts with the roles and permissions of the application. */
    protected string $seeder = RolePermissionSeeder::class;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        // The pages are checked by name and props. Nothing has to be built.
        $this->withoutVite();
    }
}
