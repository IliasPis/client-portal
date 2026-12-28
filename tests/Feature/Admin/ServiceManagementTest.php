<?php

use App\Enums\Role;
use App\Enums\ServiceCategory;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceDomainDetail;
use App\Models\ServiceHostingDetail;
use App\Models\ServiceType;
use App\Models\User;
use App\Models\Website;

beforeEach(function () {
    $this->actingAs(User::factory()->staff(Role::Admin)->create());
    $this->client = Client::factory()->create();
    $this->type = fn (ServiceCategory $category) => ServiceType::factory()->create(['category' => $category]);
});

test('the category of the type decides which details are kept', function () {
    $values = [
        'client_id' => $this->client->id,
        'service_type_id' => ($this->type)(ServiceCategory::Hosting)->id,
        'name' => 'Hosting',
        'billing_cycle' => 'yearly',
        'status' => 'active',
        'hosting_package' => 'Business',
        'hosting_ip' => '192.0.2.10',
        'domain_registrar' => 'Example Registrar',
    ];

    $this->post(route('admin.services.store'), $values)->assertSessionHasNoErrors();

    $service = Service::sole();
    expect($service->hostingDetail->package)->toBe('Business')
        ->and(ServiceDomainDetail::count())->toBe(0);

    // Another type, and the row of the first one is gone.
    $this->put(route('admin.services.update', $service), [
        ...$values,
        'service_type_id' => ($this->type)(ServiceCategory::Domain)->id,
    ])->assertSessionHasNoErrors();

    expect(ServiceHostingDetail::count())->toBe(0)
        ->and($service->fresh()->domainDetail->registrar)->toBe('Example Registrar');
});

test('the website of a service has to belong to the same client', function () {
    $this->post(route('admin.services.store'), [
        'client_id' => $this->client->id,
        'website_id' => Website::factory()->create()->id,
        'service_type_id' => ($this->type)(ServiceCategory::Hosting)->id,
        'name' => 'Hosting',
        'billing_cycle' => 'yearly',
        'status' => 'active',
    ])->assertSessionHasErrors('website_id');
});

test('a new price is written to the audit log and a new name is not', function () {
    $service = Service::factory()->for($this->client)->create(['client_price' => 100]);
    $update = fn (array $values) => $this->put(route('admin.services.update', $service), [
        'service_type_id' => $service->service_type_id,
        'name' => $service->name,
        'billing_cycle' => 'yearly',
        'status' => 'active',
        'internal_cost' => 40,
        'client_price' => 100,
        ...$values,
    ])->assertSessionHasNoErrors();

    $update(['name' => 'Better name']);
    expect(AuditLog::count())->toBe(0);

    $update(['client_price' => 150]);
    expect(AuditLog::sole())
        ->action->toBe('service.price_changed')
        ->previous_value->toEqual(['client_price' => 100])
        ->new_value->toEqual(['client_price' => 150]);
});

test('services can be found by their website and filtered by category', function () {
    $website = Website::factory()->for($this->client)->create(['domain' => 'olivegrove.example']);
    $service = Service::factory()->for($this->client)->for($website)->create([
        'service_type_id' => ($this->type)(ServiceCategory::Hosting)->id,
    ]);
    Service::factory()->create();

    foreach ([['search' => 'olivegrove'], ['category' => 'hosting']] as $filter) {
        $this->get(route('admin.services.index', $filter))
            ->assertInertia(fn ($page) => $page
                ->has('services.data', 1)
                ->where('services.data.0.id', $service->id));
    }
});
