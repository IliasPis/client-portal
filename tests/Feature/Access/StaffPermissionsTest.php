<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\TicketMessageType;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Website;
use Spatie\Permission\Models\Role as RoleRecord;

/** Takes one permission from the staff role. */
function staffWithout(Permission $permission): User
{
    RoleRecord::findByName(Role::Staff->value)->revokePermissionTo($permission);

    return User::factory()->staff()->create();
}

test('each module opens only with its permission', function (string $route, Permission $permission) {
    $this->actingAs(User::factory()->staff()->create())->get(route($route))->assertOk();
    $this->actingAs(staffWithout($permission))->get(route($route))->assertForbidden();
})->with([
    ['admin.clients.index', Permission::ViewClients],
    ['admin.websites.index', Permission::ManageWebsites],
    ['admin.services.index', Permission::ManageServices],
    ['admin.tickets.index', Permission::ManageTickets],
    ['admin.tasks.index', Permission::ManageTasks],
    ['admin.reminders.index', Permission::ManageReminders],
    ['admin.documents.index', Permission::ManageDocuments],
    ['admin.invoices.index', Permission::ManageInvoices],
]);

test('settings and the audit log follow the roles', function () {
    $open = fn (Role $role, string $route) => $this
        ->actingAs(User::factory()->staff($role)->create())
        ->get(route($route));

    $open(Role::Staff, 'admin.settings.serviceTypes')->assertForbidden();
    $open(Role::Admin, 'admin.settings.serviceTypes')->assertOk();
    $open(Role::Admin, 'admin.auditLog')->assertForbidden();
    $open(Role::SuperAdmin, 'admin.auditLog')->assertOk();
});

test('the client page and the search leave out modules without permission', function () {
    $client = Client::factory()->create(['company_name' => 'Findable Ltd']);
    Invoice::factory()->for($client)->create(['invoice_number' => 'Findable-1']);
    Website::factory()->for($client)->create(['name' => 'Findable shop']);
    $staff = staffWithout(Permission::ManageInvoices);

    $this->actingAs($staff)
        ->get(route('admin.clients.show', $client))
        ->assertInertia(fn ($page) => $page->has('client.websites', 1)->missing('client.invoices'));

    $types = $this->actingAs($staff)->getJson(route('admin.search', ['q' => 'findable']))->json('*.type');

    expect($types)->toContain('client', 'website')->not->toContain('invoice');
});

test('saving a service without the permission for costs leaves the cost alone', function () {
    $service = Service::factory()->create(['internal_cost' => 40]);

    $this->actingAs(User::factory()->staff()->create())
        ->put(route('admin.services.update', $service), [
            'service_type_id' => $service->service_type_id,
            'name' => 'New name',
            'billing_cycle' => 'yearly',
            'status' => 'active',
            'internal_cost' => 1,
        ])
        ->assertSessionHasNoErrors();

    expect($service->fresh())->name->toBe('New name')->internal_cost->toBe('40.00');
});

test('internal messages can be neither read nor written without the permission', function () {
    $ticket = Ticket::factory()->create();
    $ticket->messages()->create(['message_type' => TicketMessageType::InternalNote, 'body' => 'Only for us']);
    $staff = staffWithout(Permission::ReadInternalMessages);

    $this->actingAs($staff)->get(route('admin.tickets.show', $ticket))->assertOk()->assertDontSee('Only for us');

    // Refused, and above all not published as an ordinary answer.
    $this->actingAs($staff)
        ->post(route('admin.tickets.messages.store', $ticket), ['body' => 'Another one', 'is_internal' => true])
        ->assertForbidden();

    expect($ticket->messages()->count())->toBe(1);
});
