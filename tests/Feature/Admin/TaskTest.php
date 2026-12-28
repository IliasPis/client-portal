<?php

use App\Enums\ContactRight;
use App\Models\Client;
use App\Models\Task;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();

    $this->client = Client::factory()->create();
    $this->contact = User::factory()->contactOf($this->client, ContactRight::ViewRequests)->create();
    $this->actingAs($this->staff = User::factory()->staff()->create());

    $this->values = ['title' => 'New category page', 'priority' => 'normal', 'status' => 'todo'];
    $this->announced = fn () => Notification::sent($this->contact, PortalNotification::class)->pluck('event')->all();
});

test('a task is told to the client once it is visible to them', function () {
    $this->post(route('admin.tasks.store'), [...$this->values, 'client_id' => $this->client->id])
        ->assertSessionHasNoErrors();
    $task = Task::sole();
    $update = fn (array $values) => $this->put(route('admin.tasks.update', $task), [
        ...$this->values, 'client_id' => $this->client->id, ...$values,
    ])->assertSessionHasNoErrors();

    $update(['status' => 'in_progress']);
    expect(($this->announced)())->toBe([]);

    $update(['status' => 'in_progress', 'client_visible' => true]);
    $update(['status' => 'completed', 'client_visible' => true]);
    expect(($this->announced)())->toBe(['task.created', 'task.status']);
});

test('a task without a client is a task of the team', function () {
    $this->post(route('admin.tasks.store'), $this->values)->assertSessionHasNoErrors();
    expect(Task::sole()->client_id)->toBeNull();

    $this->post(route('admin.tasks.store'), [...$this->values, 'client_visible' => true])
        ->assertSessionHasErrors('client_visible');
});

test('the views show open tasks, my tasks and all of them', function () {
    Task::factory()->create(['assigned_to_user_id' => $this->staff->id]);
    Task::factory()->create();
    Task::factory()->create(['status' => 'completed']);

    foreach (['open' => 2, 'mine' => 1, 'all' => 3, 'nonsense' => 2] as $view => $count) {
        $this->get(route('admin.tasks.index', ['view' => $view]))
            ->assertInertia(fn ($page) => $page->has('tasks.data', $count));
    }
});
