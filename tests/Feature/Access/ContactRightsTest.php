<?php

use App\Enums\ContactRight;
use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\ActivityLogger;

beforeEach(function () {
    $this->client = Client::factory()->create();
    $this->contactWith = fn (ContactRight ...$rights) => User::factory()
        ->contactOf($this->client, ...$rights)
        ->create();
});

test('a new contact has no rights until somebody grants them', function () {
    $contact = ($this->contactWith)();

    foreach (ContactRight::cases() as $right) {
        expect($contact->hasContactRight($right))->toBeFalse();
    }
});

test('invoices need the right to see invoices', function () {
    $invoice = Invoice::factory()->for($this->client)->create();
    $with = ($this->contactWith)(ContactRight::ViewInvoices);
    $without = ($this->contactWith)(ContactRight::ViewBilling, ContactRight::ViewDocuments, ContactRight::ViewRequests);

    $this->actingAs($with)->get(route('client.invoices.index'))->assertOk();
    $this->actingAs($without)->get(route('client.invoices.index'))->assertForbidden();

    expect($with->can('view', $invoice))->toBeTrue()
        ->and($without->can('view', $invoice))->toBeFalse();
});

test('documents need the right to see documents', function () {
    $document = Document::factory()->for($this->client)->create();
    $with = ($this->contactWith)(ContactRight::ViewDocuments);
    $without = ($this->contactWith)(ContactRight::ViewInvoices);

    $this->actingAs($with)->get(route('client.documents.index'))->assertOk();
    $this->actingAs($without)->get(route('client.documents.index'))->assertForbidden();

    expect($with->can('view', $document))->toBeTrue()
        ->and($without->can('view', $document))->toBeFalse();
});

test('prices need the right to see billing', function () {
    Service::factory()->for($this->client)->create(['client_price' => 321]);

    $this->actingAs(($this->contactWith)(ContactRight::ViewBilling))
        ->get(route('client.services.index'))
        ->assertInertia(fn ($page) => $page->where('services.0.price', '321.00'));

    $this->actingAs(($this->contactWith)())
        ->get(route('client.services.index'))
        ->assertInertia(fn ($page) => $page->missing('services.0.price'));
});

test('the open balance is not mentioned to a contact without the right to see billing', function () {
    Invoice::factory()->for($this->client)->create(['total' => 124]);

    $this->actingAs(($this->contactWith)(ContactRight::ViewBilling))
        ->get(route('client.dashboard'))
        ->assertInertia(fn ($page) => $page->where('stats.outstanding', 124));

    $this->actingAs(($this->contactWith)())
        ->get(route('client.dashboard'))
        ->assertInertia(fn ($page) => $page->where('stats.outstanding', null));
});

test('without the right to see requests a contact sees only their own', function () {
    $contact = ($this->contactWith)(ContactRight::CreateRequests);
    $own = Ticket::factory()->for($this->client)->create(['created_by_user_id' => $contact->id]);
    $colleague = Ticket::factory()->for($this->client)->create();
    Task::factory()->for($this->client)->create(['client_visible' => true]);

    $this->actingAs($contact)
        ->get(route('client.requests.index'))
        ->assertInertia(fn ($page) => $page->has('tickets.data', 1)->where('tickets.data.0.id', $own->id));

    $this->actingAs($contact)->get(route('client.requests.show', $own))->assertOk();
    $this->actingAs($contact)->get(route('client.requests.show', $colleague))->assertForbidden();
    $this->actingAs($contact)->get(route('client.tasks.index'))->assertForbidden();
});

test('opening a request needs its own right', function () {
    $contact = ($this->contactWith)(ContactRight::ViewRequests);

    $this->actingAs($contact)->get(route('client.requests.create'))->assertForbidden();
    $this->actingAs($contact)
        ->post(route('client.requests.store'), [
            'ticket_category_id' => TicketCategory::create(['name' => 'Question'])->id,
            'priority' => 'normal',
            'title' => 'Hello',
            'description' => 'Hello',
        ])
        ->assertForbidden();

    expect(Ticket::count())->toBe(0);
});

test('the timeline leaves out what a contact has no right to see', function () {
    $timeline = app(ActivityLogger::class);
    $timeline->record($this->client->id, 'invoice.issued', ['number' => 'INV-1', 'amount' => 10, 'currency' => 'EUR']);
    $timeline->record($this->client->id, 'document.shared', ['name' => 'Contract']);
    $timeline->record($this->client->id, 'ticket.created', ['title' => 'Slow pages']);
    $timeline->record($this->client->id, 'maintenance.completed', ['domain' => 'shop.example']);
    $timeline->record($this->client->id, 'maintenance.completed', ['domain' => 'hidden.example'], clientVisible: false);

    $lines = fn (User $contact) => $this->actingAs($contact)
        ->get(route('client.dashboard'))
        ->inertiaProps('activity');

    expect($lines(($this->contactWith)()))->toHaveCount(1)
        ->and($lines(($this->contactWith)(ContactRight::ViewInvoices)))->toHaveCount(2)
        ->and($lines(($this->contactWith)(...ContactRight::cases())))->toHaveCount(4);
});

test('the interface receives the rights of the contact and no other part of the account', function () {
    $contact = ($this->contactWith)(ContactRight::ViewInvoices);

    $this->actingAs($contact)
        ->get(route('client.dashboard'))
        ->assertInertia(fn ($page) => $page->where('auth', [
            'id' => $contact->id,
            'name' => $contact->name,
            'email' => $contact->email,
            'side' => 'client',
            'can' => ['can_view_invoices'],
        ]));
});

test('a list of the client keeps what the team removed only for itself', function () {
    $contact = ($this->contactWith)(...ContactRight::cases());
    $invoice = Invoice::factory()->for($this->client)->create();
    $ticket = Ticket::factory()->for($this->client)->create(['status' => TicketStatus::Open]);
    $invoice->delete();
    $ticket->delete();

    $this->actingAs($contact)
        ->get(route('client.invoices.index'))
        ->assertInertia(fn ($page) => $page->has('invoices', 1));
    $this->actingAs($contact)
        ->get(route('client.dashboard'))
        ->assertInertia(fn ($page) => $page->where('stats.open_requests', 1));
    $this->actingAs($contact)->get(route('client.requests.show', $ticket))->assertOk();
});
