<?php

use App\Enums\ContactRight;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\PortalNotification;
use App\Services\NotificationDispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->client = Client::factory()->create();
    $this->contact = User::factory()->contactOf($this->client, ContactRight::ViewInvoices)->create(['locale' => 'el']);
    $this->invoice = ['number' => 'INV-7', 'amount' => '1234.50', 'currency' => 'EUR'];
});

test('the text is written in the language of the reader', function () {
    $notification = new PortalNotification('invoice.issued', $this->invoice, '/portal/invoices');
    $this->contact->notify($notification);

    $list = fn () => $this->actingAs($this->contact->fresh())->getJson(route('notifications.index'))->json('0');

    expect($list())
        ->title->toBe('Νέο τιμολόγιο INV-7')
        ->url->toBe('/portal/invoices')
        ->read->toBeFalse();

    // The same stored notification after the language has changed.
    $this->contact->update(['locale' => 'en']);

    expect($list()['title'])->toBe('New invoice INV-7')
        ->and(Str::ascii($list()['body']))->toContain('1,234.50');
});

test('a topic can be switched off for email and stays in the bell', function () {
    $notification = new PortalNotification('invoice.issued', $this->invoice);
    expect($notification->via($this->contact))->toBe(['database', 'mail']);

    $this->contact->update(['notification_preferences' => ['invoice' => false]]);
    expect($notification->via($this->contact))->toBe(['database']);
});

test('deactivated accounts are not told about anything', function () {
    Notification::fake();
    $this->contact->update(['is_active' => false]);
    $former = User::factory()->staff()->deactivated()->create();
    $staff = User::factory()->staff()->create();

    app(NotificationDispatcher::class)->notifyClient($this->client->id, 'invoice.issued', $this->invoice);
    app(NotificationDispatcher::class)->notifyStaff('note.client', ['client' => 'A', 'excerpt' => 'B']);

    Notification::assertNotSentTo([$this->contact, $former], PortalNotification::class);
    Notification::assertSentTo($staff, PortalNotification::class);
});

test('nobody is told about something that was rolled back', function () {
    rescue(fn () => DB::transaction(function () {
        Invoice::factory()->for($this->client)->create();
        $this->contact->notify(new PortalNotification('invoice.issued', $this->invoice));

        throw new RuntimeException('Something went wrong');
    }), report: false);

    expect($this->contact->notifications()->count())->toBe(0);
});

test('a notification can be read only by the person it was sent to', function () {
    $this->contact->notify(new PortalNotification('invoice.issued', $this->invoice));
    $this->contact->notify(new PortalNotification('invoice.paid', $this->invoice));
    $id = $this->contact->notifications()->first()->id;
    $other = User::factory()->contactOf($this->client)->create();

    $this->actingAs($other)->post(route('notifications.read', $id))->assertNotFound();
    expect($this->contact->unreadNotifications()->count())->toBe(2);

    $this->actingAs($this->contact)->post(route('notifications.read', $id));
    expect($this->contact->unreadNotifications()->count())->toBe(1);

    $this->actingAs($this->contact)->post(route('notifications.readAll'));
    expect($this->contact->unreadNotifications()->count())->toBe(0);
});

test('a title typed by a user cannot become a link in an email', function () {
    $mail = (new PortalNotification('ticket.message', [
        'number' => 1,
        'title' => '[Sign in](https://phishing.example)',
        'client' => 'Olive Grove Foods',
    ]))->toMail($this->contact);

    expect((string) $mail->render())
        ->not->toContain('href="https://phishing.example"')
        ->toContain('phishing.example');
});
