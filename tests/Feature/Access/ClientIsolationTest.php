<?php

use App\Enums\ContactRight;
use App\Enums\NoteVisibility;
use App\Enums\ReminderOwner;
use App\Models\Client;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Note;
use App\Models\Reminder;
use App\Models\Service;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Website;

/** One record of every kind, visible to the client it belongs to. */
function recordsOf(Client $client): array
{
    return [
        'website' => Website::factory()->for($client)->create(),
        'service' => Service::factory()->for($client)->create(),
        'ticket' => Ticket::factory()->for($client)->create(),
        'task' => Task::factory()->for($client)->create(['client_visible' => true]),
        'invoice' => Invoice::factory()->for($client)->create(),
        'document' => Document::factory()->for($client)->create(),
        'note' => Note::create([
            'client_id' => $client->id, 'visibility' => NoteVisibility::Shared, 'body' => 'Hello',
        ]),
        'reminder' => Reminder::create([
            'client_id' => $client->id, 'owner_type' => ReminderOwner::Client, 'title' => 'Call', 'remind_at' => today(),
        ]),
    ];
}

beforeEach(function () {
    $this->own = Client::factory()->create();
    $this->other = Client::factory()->create();

    // Every right there is, so that only the client can make the difference.
    $this->contact = User::factory()->contactOf($this->own, ...ContactRight::cases())->create();
});

test('a contact sees the records of their client', function () {
    foreach (recordsOf($this->own) as $kind => $record) {
        expect($this->contact->can('view', $record))->toBeTrue("Expected to see the {$kind}.");
    }
});

test('a contact sees nothing of another client', function () {
    foreach (recordsOf($this->other) as $kind => $record) {
        expect($this->contact->can('view', $record))->toBeFalse("Expected not to see the {$kind}.");
    }
});

test('a contact changes nothing, apart from the reminders of their client', function () {
    foreach (recordsOf($this->own) as $kind => $record) {
        expect($this->contact->can('update', $record))->toBe($kind === 'reminder')
            ->and($this->contact->can('delete', $record))->toBeFalse();
    }
});

test('no list of the client side contains a record of another client', function () {
    recordsOf($this->own);
    recordsOf($this->other);

    $lists = [
        'websites' => 'websites', 'services' => 'services', 'requests' => 'tickets.data', 'tasks' => 'tasks',
        'invoices' => 'invoices', 'documents' => 'documents', 'notes' => 'notes', 'reminders' => 'reminders',
    ];

    foreach ($lists as $page => $prop) {
        $this->actingAs($this->contact)
            ->get(route("client.{$page}.index"))
            ->assertOk()
            ->assertInertia(fn ($inertia) => $inertia->has($prop, 1));
    }
});

test('a single page of another client is forbidden', function () {
    $records = recordsOf($this->other);

    $this->actingAs($this->contact)->get(route('client.websites.show', $records['website']))->assertForbidden();
    $this->actingAs($this->contact)->get(route('client.requests.show', $records['ticket']))->assertForbidden();
    $this->actingAs($this->contact)
        ->post(route('client.requests.messages.store', $records['ticket']), ['body' => 'Hello'])
        ->assertForbidden();
    $this->actingAs($this->contact)
        ->patch(route('client.reminders.update', $records['reminder']), ['status' => 'completed'])
        ->assertForbidden();
});

test('a request cannot point to a website or a service of another client', function () {
    $records = recordsOf($this->other);

    $this->actingAs($this->contact)
        ->post(route('client.requests.store'), [
            'website_id' => $records['website']->id,
            'service_id' => $records['service']->id,
            'priority' => 'normal',
            'title' => 'Hello',
            'description' => 'Hello',
        ])
        ->assertSessionHasErrors(['website_id', 'service_id']);
});
