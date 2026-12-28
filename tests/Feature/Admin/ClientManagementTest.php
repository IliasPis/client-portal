<?php

use App\Enums\ClientStatus;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Website;

beforeEach(function () {
    $this->actingAs($this->admin = User::factory()->staff()->create());
});

test('clients can be found by name, VAT number and domain', function (string $search) {
    $client = Client::factory()->create(['company_name' => 'Olive Grove Foods', 'vat_number' => 'EL000000001']);
    Website::factory()->for($client)->create(['domain' => 'olivegrove.example']);
    Client::factory()->create();

    $this->get(route('admin.clients.index', ['search' => $search]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Clients/Index')
            ->has('clients.data', 1)
            ->where('clients.data.0.id', $client->id));
})->with(['olive', 'EL000000001', 'olivegrove.example']);

test('a column nobody offers for sorting is ignored', function () {
    $this->get(route('admin.clients.index', ['sort' => 'internal_notes', 'direction' => 'sideways']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('filters.sort', 'company_name')->where('filters.direction', 'asc'));
});

test('a client can be added and changed', function () {
    $this->post(route('admin.clients.store'), [
        'company_name' => 'Old Name',
        'status' => 'lead',
        'priority' => 'normal',
    ])->assertRedirect(route('admin.clients.show', $client = Client::sole()));

    $this->put(route('admin.clients.update', $client), [
        'company_name' => 'New Name',
        'status' => 'active',
        'priority' => 'high',
    ])->assertSessionHasNoErrors();

    expect($client->fresh())->company_name->toBe('New Name')->status->toBe(ClientStatus::Active);
});

test('a VAT number belongs to one client', function () {
    Client::factory()->create(['vat_number' => 'EL123456789']);

    $this->post(route('admin.clients.store'), [
        'company_name' => 'Second Ltd',
        'vat_number' => 'EL123456789',
        'status' => 'lead',
        'priority' => 'normal',
    ])->assertSessionHasErrors('vat_number');
});

test('archiving a client is written to the audit log', function () {
    $client = Client::factory()->create();

    $this->patch(route('admin.clients.archive', $client));

    expect($client->fresh()->status)->toBe(ClientStatus::Archived)
        ->and(AuditLog::sole())
        ->action->toBe('client.archived')
        ->entity_label->toBe($client->company_name)
        ->previous_value->toBe(['status' => 'active'])
        ->new_value->toBe(['status' => 'archived'])
        ->actor_user_id->toBe($this->admin->id);
});

test('removing a client ends its access and keeps its records', function () {
    $client = Client::factory()->create();
    $contact = User::factory()->contactOf($client)->create();
    Invoice::factory()->for($client)->create();

    $this->delete(route('admin.clients.destroy', $client))->assertRedirect(route('admin.clients.index'));

    expect($client->fresh()->trashed())->toBeTrue()
        ->and($contact->fresh()->is_active)->toBeFalse()
        ->and(Invoice::count())->toBe(1);
});

test('tags are shared between clients', function () {
    [$first, $second] = Client::factory(2)->create();

    foreach ([$first, $first, $second] as $client) {
        $this->post(route('admin.clients.tags.attach', $client), ['name' => 'Wholesale'])->assertSessionHasNoErrors();
    }

    expect($first->tags()->count())->toBe(1)
        ->and($second->tags()->sole()->id)->toBe($first->tags()->sole()->id);

    $this->delete(route('admin.clients.tags.detach', [$first, $first->tags()->sole()]));

    expect($first->tags()->count())->toBe(0)->and($second->tags()->count())->toBe(1);
});
