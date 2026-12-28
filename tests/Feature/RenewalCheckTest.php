<?php

use App\Enums\Priority;
use App\Enums\ReminderOwner;
use App\Enums\ServiceStatus;
use App\Models\Reminder;
use App\Models\Service;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->travelTo('2026-03-01 08:00');
    $this->staff = User::factory()->staff()->create();
    $this->expiring = fn (int $days, array $values = []) => Service::factory()->create([
        'expiration_date' => today()->addDays($days), ...$values,
    ]);
    $this->check = fn () => $this->artisan('renewals:check')->assertSuccessful();
});

test('each threshold is announced once', function () {
    ($this->expiring)(30);

    // Every day from the first notice until after the expiry date.
    foreach (range(0, 32) as $day) {
        $this->travelTo("2026-03-01 08:00 +{$day} days");
        ($this->check)();
        ($this->check)();
    }

    $days = Notification::sent($this->staff, PortalNotification::class)->map(fn ($notice) => $notice->params['days']);

    expect($days->all())->toBe([30, 14, 7, 1])
        ->and(Reminder::count())->toBe(4);
});

test('a missed run is made up for with one notice and not with several', function () {
    ($this->expiring)(30);

    $this->travelTo('2026-03-01 08:00 +25 days');
    ($this->check)();
    ($this->check)();

    $notices = Notification::sent($this->staff, PortalNotification::class);

    expect($notices)->toHaveCount(1)
        ->and($notices->first()->params['days'])->toBe(5);
});

test('a service that was renewed starts again', function () {
    $service = ($this->expiring)(5);
    ($this->check)();

    $service->update(['expiration_date' => today()->addDays(370)]);
    ($this->check)();
    expect(Reminder::count())->toBe(1);

    $this->travel(363)->days();
    ($this->check)();
    expect(Reminder::count())->toBe(2);
});

test('expired, cancelled and removed services are left out', function () {
    ($this->expiring)(-1);
    ($this->expiring)(5, ['status' => ServiceStatus::Cancelled]);
    ($this->expiring)(5)->delete();
    ($this->expiring)(31);

    ($this->check)();

    Notification::assertNothingSent();
});

test('the reminder belongs to the team and names the service', function () {
    $service = ($this->expiring)(1, ['name' => 'Web hosting']);

    ($this->check)();

    expect(Reminder::sole())
        ->owner_type->toBe(ReminderOwner::Staff)
        ->service_id->toBe($service->id)
        ->title->toBe('“Web hosting” expires tomorrow')
        ->priority->toBe(Priority::High);
});
