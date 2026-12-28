<?php

use App\Enums\ContactRight;
use App\Models\Client;
use App\Models\MaintenanceLog;
use App\Models\User;
use App\Models\Website;

beforeEach(function () {
    $this->actingAs(User::factory()->staff()->create());
    $this->client = Client::factory()->create();
});

test('a website can be added and found by its domain', function () {
    $this->post(route('admin.websites.store'), [
        'client_id' => $this->client->id,
        'name' => 'Olive Grove store',
        'domain' => 'olivegrove.example',
        'status' => 'active',
    ])->assertSessionHasNoErrors();
    Website::factory()->create();

    $this->get(route('admin.websites.index', ['search' => 'olivegrove']))
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Websites/Index')
            ->has('websites.data', 1)
            ->where('websites.data.0.client.id', $this->client->id));
});

test('a domain exists once', function () {
    Website::factory()->create(['domain' => 'taken.example']);

    $this->post(route('admin.websites.store'), [
        'client_id' => $this->client->id,
        'name' => 'Copy',
        'domain' => 'taken.example',
        'status' => 'active',
    ])->assertSessionHasErrors('domain');
});

test('a website cannot be moved to another client', function () {
    $website = Website::factory()->for($this->client)->create();

    $this->put(route('admin.websites.update', $website), [
        'client_id' => Client::factory()->create()->id,
        'name' => 'New name',
        'domain' => $website->domain,
        'status' => 'active',
    ])->assertSessionHasNoErrors();

    expect($website->fresh())->name->toBe('New name')->client_id->toBe($this->client->id);
});

test('addresses have to be web addresses', function () {
    $this->post(route('admin.websites.store'), [
        'client_id' => $this->client->id,
        'name' => 'Shop',
        'domain' => 'shop.example',
        'status' => 'active',
        'production_url' => 'javascript:alert(1)',
        'staging_url' => 'ftp://shop.example',
    ])->assertSessionHasErrors(['production_url', 'staging_url']);
});

test('the client sees a maintenance log with its checks, unless it was kept internal', function () {
    $website = Website::factory()->for($this->client)->create();
    $log = fn (array $values) => $this->post(route('admin.maintenance-logs.store'), [
        'website_id' => $website->id,
        'performed_at' => today()->toDateString(),
        'items' => ['backup_created', 'plugins_updated'],
        ...$values,
    ]);

    $log(['notes_client' => 'All updates tested', 'client_visible' => true])->assertSessionHasNoErrors();
    $log(['notes_client' => 'Not for the client', 'client_visible' => false])->assertSessionHasNoErrors();
    $log(['items' => ['something_else']])->assertSessionHasErrors('items.0');

    expect(MaintenanceLog::count())->toBe(2);

    $this->actingAs(User::factory()->contactOf($this->client, ContactRight::ViewRequests)->create())
        ->get(route('client.websites.show', $website))
        ->assertInertia(fn ($page) => $page
            ->has('website.maintenance_logs', 1)
            ->where('website.maintenance_logs.0.notes', 'All updates tested')
            ->where('website.maintenance_logs.0.items', ['backup_created', 'plugins_updated']));
});
