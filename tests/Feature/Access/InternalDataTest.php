<?php

use App\Enums\ContactRight;
use App\Enums\NoteVisibility;
use App\Enums\Priority;
use App\Enums\ReminderOwner;
use App\Enums\Role;
use App\Enums\TicketMessageType;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\MaintenanceLog;
use App\Models\Note;
use App\Models\Reminder;
use App\Models\Service;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Website;

/*
| Every internal field below contains the word SECRET. The tests look for it
| in the whole response, so it does not matter whether a page draws the
| field: it must never leave the server.
*/

beforeEach(function () {
    $this->client = Client::factory()->create([
        'internal_notes' => 'SECRET note about the client',
        'next_action' => 'SECRET next step',
    ]);
    $this->website = Website::factory()->for($this->client)->create([
        'server' => 'SECRET-server',
        'server_ip' => '203.0.113.99',
        'database_name' => 'SECRET_database',
        'internal_notes' => 'SECRET note about the website',
    ]);
    $this->service = Service::factory()->for($this->client)->for($this->website)->create([
        'internal_cost' => 4242.42,
        'notes_internal' => 'SECRET margin',
    ]);
    $this->ticket = Ticket::factory()->for($this->client)->for($this->website)->create();
    $this->ticket->messages()->create([
        'message_type' => TicketMessageType::InternalNote,
        'body' => 'SECRET note about the request',
    ]);
    $this->contact = User::factory()->contactOf($this->client, ...ContactRight::cases())->create();

    Note::create([
        'client_id' => $this->client->id,
        'visibility' => NoteVisibility::Internal,
        'body' => 'SECRET note',
    ]);
    // It carries the client_id, although it was written for the team.
    Reminder::create([
        'client_id' => $this->client->id,
        'owner_type' => ReminderOwner::Staff,
        'title' => 'SECRET reminder about an unpaid invoice',
        'remind_at' => today(),
        'priority' => Priority::High,
    ]);
    Task::factory()->for($this->client)->create(['title' => 'SECRET task']);
    Invoice::factory()->for($this->client)->draft()->create(['invoice_number' => 'SECRET-1']);
    MaintenanceLog::create([
        'website_id' => $this->website->id,
        'performed_at' => today(),
        'notes_internal' => 'SECRET finding',
        'notes_client' => 'All good',
    ]);
});

test('no page of the client side contains internal data', function () {
    $pages = [
        route('client.dashboard'),
        route('client.websites.index'),
        route('client.websites.show', $this->website),
        route('client.services.index'),
        route('client.requests.index'),
        route('client.requests.create'),
        route('client.requests.show', $this->ticket),
        route('client.tasks.index'),
        route('client.notes.index'),
        route('client.reminders.index', ['view' => 'all']),
        route('client.documents.index'),
        route('client.invoices.index'),
        route('profile.edit'),
    ];

    foreach ($pages as $page) {
        $this->actingAs($this->contact)
            ->get($page)
            ->assertOk()
            ->assertDontSee('SECRET')
            ->assertDontSee('203.0.113.99')
            ->assertDontSee('4242.42');
    }
});

test('the team sees the internal part of the same request', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.tickets.show', $this->ticket))
        ->assertOk()
        ->assertSee('SECRET note about the request');
});

test('the costs of a service are shown only with the permission for them', function () {
    $page = route('admin.services.show', $this->service);

    $this->actingAs(User::factory()->staff(Role::Admin)->create())->get($page)->assertSee('4242.42');
    $this->actingAs(User::factory()->staff()->create())->get($page)->assertOk()->assertDontSee('4242.42');
});
