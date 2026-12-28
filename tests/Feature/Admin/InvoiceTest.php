<?php

use App\Enums\ContactRight;
use App\Enums\InvoiceStatus;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\File;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Notification::fake();
    Storage::fake('local');

    $this->client = Client::factory()->create();
    $this->accountant = User::factory()->contactOf($this->client, ContactRight::ViewInvoices)->create();
    $this->colleague = User::factory()->contactOf($this->client, ContactRight::ViewRequests)->create();
    $this->staff = User::factory()->staff()->create();

    $this->values = [
        'client_id' => $this->client->id,
        'invoice_number' => 'INV-1',
        'issue_date' => '2026-03-01',
        'due_date' => '2026-03-31',
        'subtotal' => '100.10',
        'vat_amount' => '24.02',
        'total' => '124.12',
        'status' => 'draft',
    ];
    $this->save = fn (array $values = [], ?Invoice $invoice = null) => $this->actingAs($this->staff)->call(
        $invoice ? 'PUT' : 'POST',
        $invoice ? route('admin.invoices.update', $invoice) : route('admin.invoices.store'),
        [...$this->values, ...$values],
    );
    $this->announced = fn () => Notification::sent($this->accountant, PortalNotification::class)->pluck('event')->all();
});

test('the client learns about an invoice when it stops being a draft', function () {
    ($this->save)()->assertSessionHasNoErrors();
    $invoice = Invoice::sole();

    expect(($this->announced)())->toBe([])
        ->and($this->accountant->can('view', $invoice))->toBeFalse()
        ->and($this->client->activityLogs()->count())->toBe(0);

    ($this->save)(['status' => 'sent'], $invoice);
    ($this->save)(['status' => 'overdue'], $invoice);
    ($this->save)(['status' => 'paid'], $invoice);
    ($this->save)(['status' => 'paid'], $invoice);

    expect(($this->announced)())->toBe(['invoice.issued', 'invoice.overdue', 'invoice.paid'])
        ->and($this->accountant->can('view', $invoice))->toBeTrue()
        ->and($this->client->activityLogs()->count())->toBe(3);
});

test('only contacts with the right to see invoices are told', function () {
    ($this->save)(['status' => 'sent']);

    Notification::assertSentTo($this->accountant, PortalNotification::class);
    Notification::assertNotSentTo($this->colleague, PortalNotification::class);
});

test('the total has to be the sum of net amount and VAT', function () {
    ($this->save)(['total' => '124.13'])->assertSessionHasErrors('total');
    ($this->save)(['subtotal' => '0.10', 'vat_amount' => '0.20', 'total' => '0.30'])->assertSessionHasNoErrors();
});

test('a new PDF replaces the stored one', function () {
    ($this->save)(['pdf' => UploadedFile::fake()->create('first.pdf', 10, 'application/pdf')]);
    $first = File::sole();

    ($this->save)(['pdf' => UploadedFile::fake()->create('second.pdf', 10, 'application/pdf')], Invoice::sole());

    expect(File::sole()->original_filename)->toBe('second.pdf');
    Storage::disk('local')->assertMissing($first->storage_key);
    Storage::disk('local')->assertExists(File::sole()->storage_key);
});

test('saving without a file keeps the PDF', function () {
    ($this->save)(['pdf' => UploadedFile::fake()->create('first.pdf', 10, 'application/pdf')]);
    ($this->save)(['status' => 'sent'], Invoice::sole())->assertSessionHasNoErrors();

    expect(Invoice::sole()->pdfFile->original_filename)->toBe('first.pdf');
});

test('changes of amounts are written to the audit log', function () {
    ($this->save)();
    ($this->save)(['subtotal' => '200.00', 'vat_amount' => '48.00', 'total' => '248.00'], Invoice::sole());

    expect(AuditLog::orderBy('id')->pluck('action')->all())->toBe(['invoice.created', 'invoice.changed'])
        ->and(AuditLog::where('action', 'invoice.changed')->sole()->new_value)
        ->toEqual(['subtotal' => 200, 'vat_amount' => 48, 'total' => 248]);
});

test('removing an invoice keeps it for the client until it is removed for both', function () {
    $invoice = Invoice::factory()->for($this->client)->create();

    $this->actingAs($this->staff)->delete(route('admin.invoices.destroy', $invoice));
    expect(Invoice::count())->toBe(0)
        ->and($this->accountant->can('view', $invoice->fresh()))->toBeTrue();

    $invoice->fresh()->restore();
    $this->actingAs($this->staff)->delete(route('admin.invoices.destroy', $invoice), ['also_for_client' => true]);
    expect(Invoice::withTrashed()->count())->toBe(0)
        ->and(AuditLog::orderBy('id')->pluck('action')->all())->toBe(['invoice.removed', 'invoice.deleted'])
        ->and(InvoiceStatus::outstanding())->not->toContain(InvoiceStatus::Draft);
});
