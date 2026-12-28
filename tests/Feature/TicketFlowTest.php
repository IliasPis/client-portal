<?php

use App\Enums\ContactRight;
use App\Enums\TicketMessageType;
use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\File;
use App\Models\Service;
use App\Models\ServiceType;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Models\Website;
use App\Notifications\PortalNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Notification::fake();
    Storage::fake('local');

    $this->client = Client::factory()->create();
    $this->website = Website::factory()->for($this->client)->create();
    $this->contact = User::factory()
        ->contactOf($this->client, ContactRight::CreateRequests, ContactRight::ViewRequests)
        ->create();
    $this->staff = User::factory()->staff()->create();

    $this->open = fn (array $values = []) => $this->actingAs($this->contact)->post(route('client.requests.store'), [
        'website_id' => $this->website->id,
        'ticket_category_id' => TicketCategory::query()->firstOrCreate(['name' => 'Question'])->id,
        'priority' => 'high',
        'title' => 'Checkout is broken',
        'description' => 'Customers cannot pay.',
        ...$values,
    ]);
});

test('a request keeps its text as the first message and tells the team', function () {
    ($this->open)()->assertSessionHasNoErrors();

    $ticket = Ticket::sole();
    expect($ticket)
        ->client_id->toBe($this->client->id)
        ->status->toBe(TicketStatus::New)
        ->created_by_user_id->toBe($this->contact->id)
        ->and($ticket->messages()->sole())
        ->body->toBe('Customers cannot pay.')
        ->message_type->toBe(TicketMessageType::ClientMessage);

    Notification::assertSentTo(
        $this->staff,
        fn (PortalNotification $notification) => $notification->event === 'ticket.created',
    );
    Notification::assertSentTo(
        $this->contact,
        fn (PortalNotification $notification) => $notification->event === 'ticket.received',
    );
    expect(Task::count())->toBe(0);
});

test('a category for work opens a task that the client can follow', function () {
    $category = TicketCategory::create(['name' => 'Something does not work', 'creates_task' => true]);

    ($this->open)(['ticket_category_id' => $category->id]);

    expect(Task::sole())
        ->related_ticket_id->toBe(Ticket::sole()->id)
        ->client_visible->toBeTrue()
        ->title->toBe('Checkout is broken');
});

test('categories of a plan are offered only with that plan', function () {
    $category = fn (ServiceType $type) => TicketCategory::create(['service_type_id' => $type->id, 'name' => 'Work']);
    $own = Service::factory()->for($this->client)->create();
    $ownCategory = $category($own->serviceType);
    $foreignCategory = $category(ServiceType::factory()->create());

    $offered = $this->actingAs($this->contact)->get(route('client.requests.create'))->inertiaProps('categories');
    expect(array_column($offered, 'id'))->toContain($ownCategory->id)->not->toContain($foreignCategory->id);

    ($this->open)(['ticket_category_id' => $ownCategory->id])->assertSessionHasErrors('ticket_category_id');
    ($this->open)(['ticket_category_id' => $foreignCategory->id])->assertSessionHasErrors('ticket_category_id');
    ($this->open)(['ticket_category_id' => $ownCategory->id, 'service_id' => $own->id])->assertSessionHasNoErrors();
});

test('the link in a request has to be a web address', function () {
    ($this->open)(['url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
    ($this->open)(['url' => 'https://shop.example/checkout'])->assertSessionHasNoErrors();
});

test('attachments are limited in number and type and stored under a random name', function () {
    $images = fn (int $count) => array_map(fn (int $i) => UploadedFile::fake()->image("photo-{$i}.jpg"), range(1, $count));

    ($this->open)(['attachments' => $images(6)])->assertSessionHasErrors('attachments');
    ($this->open)(['attachments' => [UploadedFile::fake()->create('script.php', 1)]])
        ->assertSessionHasErrors('attachments.0');
    expect(Storage::disk('local')->allFiles())->toBe([]);

    ($this->open)(['attachments' => $images(2)])->assertSessionHasNoErrors();

    $file = File::first();
    expect(File::count())->toBe(2)
        ->and($file->original_filename)->toBe('photo-1.jpg')
        ->and($file->storage_key)->not->toContain('photo');
    Storage::disk('local')->assertExists($file->storage_key);
});

test('a client cannot write an internal note', function () {
    $ticket = Ticket::factory()->for($this->client)->create();

    $this->actingAs($this->contact)
        ->post(route('client.requests.messages.store', $ticket), ['body' => 'Any news?', 'is_internal' => true])
        ->assertSessionHasNoErrors();

    expect($ticket->messages()->sole()->message_type)->toBe(TicketMessageType::ClientMessage);
});

test('an answer reaches the client, an internal note nobody', function () {
    $ticket = Ticket::factory()->for($this->client)->create(['created_by_user_id' => $this->contact->id]);
    $write = fn (array $values) => $this
        ->actingAs($this->staff)
        ->post(route('admin.tickets.messages.store', $ticket), $values);

    $write(['body' => 'Looks like the plugin.', 'is_internal' => true])->assertSessionHasNoErrors();
    Notification::assertNothingSent();
    expect($ticket->fresh()->first_response_at)->toBeNull()
        ->and($this->client->activityLogs()->count())->toBe(0);

    $write(['body' => 'We are looking into it.'])->assertSessionHasNoErrors();
    Notification::assertSentTo(
        $this->contact,
        fn (PortalNotification $notification) => $notification->event === 'ticket.reply',
    );
    expect($ticket->fresh()->first_response_at)->not->toBeNull();

    $this->actingAs($this->contact)
        ->get(route('client.requests.show', $ticket))
        ->assertInertia(fn ($page) => $page
            ->has('ticket.messages', 1)
            ->where('ticket.messages.0.body', 'We are looking into it.'));
});

test('a new status is dated and told to the client', function () {
    $ticket = Ticket::factory()->for($this->client)->create(['created_by_user_id' => $this->contact->id]);
    $update = fn (string $status) => $this->actingAs($this->staff)->put(route('admin.tickets.update', $ticket), [
        'status' => $status,
        'priority' => 'urgent',
        'assigned_to_user_id' => $this->staff->id,
    ])->assertSessionHasNoErrors();

    $update('completed');
    expect($ticket->fresh())
        ->status->toBe(TicketStatus::Completed)
        ->resolved_at->not->toBeNull()
        ->assigned_to_user_id->toBe($this->staff->id);

    $update('completed');
    Notification::assertSentToTimes($this->contact, PortalNotification::class, 1);

    $update('in_progress');
    expect($ticket->fresh()->resolved_at)->toBeNull();
});

test('a request can be assigned only to an active member of the team', function () {
    $ticket = Ticket::factory()->for($this->client)->create();
    $former = User::factory()->staff()->deactivated()->create();

    foreach ([$former, $this->contact] as $user) {
        $this->actingAs($this->staff)
            ->put(route('admin.tickets.update', $ticket), [
                'status' => 'open', 'priority' => 'normal', 'assigned_to_user_id' => $user->id,
            ])
            ->assertSessionHasErrors('assigned_to_user_id');
    }
});

test('an answer of the client brings a removed request back to the team', function () {
    $ticket = Ticket::factory()->for($this->client)->create();
    $this->actingAs($this->staff)->delete(route('admin.tickets.destroy', $ticket));
    $this->actingAs($this->staff)->get(route('admin.tickets.show', $ticket))->assertNotFound();

    $this->actingAs($this->contact)
        ->post(route('client.requests.messages.store', $ticket), ['body' => 'It happened again.'])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->staff)->get(route('admin.tickets.show', $ticket))->assertOk();
});

test('deleting a request for both sides deletes its files too', function () {
    ($this->open)(['attachments' => [UploadedFile::fake()->image('photo.jpg')]]);

    $this->actingAs($this->staff)
        ->delete(route('admin.tickets.destroy', Ticket::sole()), ['also_for_client' => true])
        ->assertRedirect(route('admin.tickets.index'));

    expect(Ticket::withTrashed()->count())->toBe(0)
        ->and(File::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('the lists of the team put the most urgent request first', function () {
    foreach (['low', 'urgent', 'normal'] as $priority) {
        Ticket::factory()->create(['title' => $priority, 'priority' => $priority]);
    }

    $tickets = $this->actingAs($this->staff)->get(route('admin.tickets.index'))->inertiaProps('tickets.data');

    expect(array_column($tickets, 'title'))->toBe(['urgent', 'normal', 'low']);
});
