<?php

use App\Models\Client;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\ServiceCatalogueSeeder;
use Illuminate\Support\Facades\Storage;

test('demo accounts are created only on a local machine', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0);
});

test('the demo data can be created and its dashboards open', function () {
    Storage::fake('local');
    $this->seed(ServiceCatalogueSeeder::class);
    $this->artisan('db:seed', ['--class' => DemoDataSeeder::class])->assertSuccessful();

    expect(Client::count())->toBe(4)
        ->and(User::pluck('email')->every(fn (string $email) => str_ends_with($email, '.example')))->toBeTrue();

    foreach (['admin@portal.example' => 'admin', 'owner@olivegrove.example' => 'client'] as $email => $side) {
        // Each account has its own password hash, and the session is tied to it.
        $this->flushSession();
        $this->actingAs(User::firstWhere('email', $email))->get(route("{$side}.dashboard"))->assertOk();
    }
});
