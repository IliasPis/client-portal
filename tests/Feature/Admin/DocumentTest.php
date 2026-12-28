<?php

use App\Enums\ContactRight;
use App\Enums\TicketMessageType;
use App\Models\Client;
use App\Models\Document;
use App\Models\File;
use App\Models\Invoice;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Notification::fake();
    Storage::fake('local');

    $this->client = Client::factory()->create();
    $this->contact = User::factory()->contactOf($this->client, ...ContactRight::cases())->create();
    $this->staff = User::factory()->staff()->create();

    $this->upload = fn (array $values = []) => $this->actingAs($this->staff)->post(route('admin.documents.store'), [
        'client_id' => $this->client->id,
        'type' => 'contract',
        'file' => UploadedFile::fake()->create('contract.pdf', 20, 'application/pdf'),
        'visible_to_client' => true,
        ...$values,
    ]);
    $this->stored = function (): File {
        Storage::disk('local')->put('tickets/a.txt', 'content');

        return File::create([
            'storage_disk' => 'local', 'storage_key' => 'tickets/a.txt', 'original_filename' => 'a.txt',
            'mime_type' => 'text/plain', 'size_bytes' => 7, 'uploaded_by_user_id' => $this->staff->id,
        ]);
    };
});

test('a shared document is announced and can be downloaded', function () {
    ($this->upload)()->assertSessionHasNoErrors();
    Notification::assertSentTo($this->contact, PortalNotification::class);

    $this->actingAs($this->contact)
        ->get(route('files.download', File::sole()))
        ->assertOk()
        ->assertDownload('contract.pdf');
});

test('an internal document is neither announced nor given out', function () {
    ($this->upload)(['visible_to_client' => false])->assertSessionHasNoErrors();
    Notification::assertNothingSent();

    $this->actingAs($this->contact)->get(route('files.download', File::sole()))->assertForbidden();
    $this->actingAs($this->staff)->get(route('files.download', File::sole()))->assertOk();
});

test('a file opens only for those who may see the record it belongs to', function () {
    ($this->upload)();
    $file = File::sole();
    $stranger = User::factory()->contactOf(Client::factory()->create(), ...ContactRight::cases())->create();
    $colleague = User::factory()->contactOf($this->client)->create();

    auth()->logout();
    $this->get(route('files.download', $file))->assertRedirect(route('login'));
    $this->actingAs($stranger)->get(route('files.download', $file))->assertForbidden();
    $this->actingAs($colleague)->get(route('files.download', $file))->assertForbidden();
});

test('the PDF of a draft invoice does not open for the client', function () {
    $invoice = Invoice::factory()->for($this->client)->draft()->create(['pdf_file_id' => ($this->stored)()->id]);
    $download = fn () => $this->actingAs($this->contact)->get(route('files.download', $invoice->pdf_file_id));

    $download()->assertForbidden();
    $invoice->update(['status' => 'sent']);
    $download()->assertOk();
});

test('the attachment of an internal note stays with the team', function () {
    $message = Ticket::factory()->for($this->client)->create()->messages()->create([
        'message_type' => TicketMessageType::InternalNote,
        'body' => 'See the log',
    ]);
    $file = ($this->stored)();
    $message->attachments()->create(['file_id' => $file->id]);

    $this->actingAs($this->contact)->get(route('files.download', $file))->assertForbidden();
    $this->actingAs($this->staff)->get(route('files.download', $file))->assertOk();
});

test('a file without a record is not found', function () {
    $this->actingAs($this->staff)->get(route('files.download', ($this->stored)()))->assertNotFound();
});

test('a document removed only for the team still opens for the client', function () {
    ($this->upload)();
    $document = Document::sole();
    $this->actingAs($this->staff)->delete(route('admin.documents.destroy', $document));

    $this->actingAs($this->contact)->get(route('files.download', $document->file_id))->assertOk();

    $document->fresh()->restore();
    $this->actingAs($this->staff)->delete(route('admin.documents.destroy', $document), ['also_for_client' => true]);

    expect(File::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('a type of file that is not on the list is refused', function () {
    ($this->upload)(['file' => UploadedFile::fake()->create('page.html', 1, 'text/html')])
        ->assertSessionHasErrors('file');
});

test('when saving fails the uploaded file does not stay behind', function () {
    Document::creating(fn () => throw new RuntimeException('Something went wrong'));

    ($this->upload)()->assertServerError();

    expect(File::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
});
