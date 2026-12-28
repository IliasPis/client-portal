<?php

namespace Database\Seeders;

use App\Actions\AddTicketMessage;
use App\Actions\OpenRequest;
use App\Enums\BillingCycle;
use App\Enums\ClientStatus;
use App\Enums\ContactRight;
use App\Enums\ContactTitle;
use App\Enums\DocumentType;
use App\Enums\InvoiceStatus;
use App\Enums\MaintenanceCheck;
use App\Enums\NoteVisibility;
use App\Enums\Priority;
use App\Enums\ReminderOwner;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Enums\TaskStatus;
use App\Enums\TicketMessageType;
use App\Enums\TicketStatus;
use App\Enums\WebsiteStatus;
use App\Models\Client;
use App\Models\Document;
use App\Models\File;
use App\Models\Invoice;
use App\Models\MaintenanceLog;
use App\Models\Note;
use App\Models\Reminder;
use App\Models\Service;
use App\Models\ServiceType;
use App\Models\Tag;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Models\Website;
use App\Services\ActivityLogger;
use App\Services\AuditLogger;
use App\Services\ServiceDetailSynchronizer;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A small agency with four clients, for a first look at the portal on a
 * developer's machine. Everything in it is invented: the domains end in
 * ".example" and the addresses come from the ranges reserved for
 * documentation.
 *
 * Requests and answers go through the same actions as in the application,
 * so the timeline, the tasks and the notifications look the way they would
 * after a few weeks of use.
 */
class DemoDataSeeder extends Seeder
{
    private string $password;

    private User $admin;

    private User $staff;

    /** @var array<int, int> Steps per day, see at(). */
    private array $steps = [];

    public function __construct(
        private readonly OpenRequest $openRequest,
        private readonly AddTicketMessage $addMessage,
        private readonly ActivityLogger $activity,
        private readonly AuditLogger $audit,
        private readonly ServiceDetailSynchronizer $details,
    ) {
        // New for every run and shown once at the end, so a demo that ends
        // up on a public address does not have a password from GitHub.
        $this->password = Str::password(14, symbols: false);
    }

    public function run(): void
    {
        // The notices should be in the bell at once and in nobody's mailbox.
        config(['queue.default' => 'sync', 'mail.default' => 'array']);

        $this->admin = $this->account('Alex Rivers', 'admin@portal.example', Role::SuperAdmin);
        $this->staff = $this->account('Sam Keller', 'staff@portal.example', Role::Staff);

        $this->oliveGrove();
        $this->blueShutter();
        $this->clayAndKiln();
        $this->northside();

        Reminder::create([
            'created_by_user_id' => $this->admin->id,
            'owner_type' => ReminderOwner::Staff,
            'title' => 'Plan the maintenance windows of next month',
            'remind_at' => today()->addDays(5),
            'priority' => Priority::Normal,
            'assigned_to_user_id' => $this->staff->id,
        ]);

        $this->command->newLine();
        $this->command->table(['Demo account', 'Side'], [
            ['admin@portal.example', 'Team, full access'],
            ['staff@portal.example', 'Team, without prices, settings and audit log'],
            ['owner@olivegrove.example', 'Client, all rights'],
            ['accounts@olivegrove.example', 'Client, invoices only'],
            ['desk@blueshutter.example', 'Client, requests and documents'],
        ]);
        $this->command->info("Password for all of them: {$this->password}");
    }

    /** An online store with every module in use. */
    private function oliveGrove(): void
    {
        $client = $this->client('Olive Grove Foods', 'olivegrove.example', [
            'contact_name' => 'Eleni Marou',
            'vat_number' => 'EL000000001',
            'priority' => Priority::High,
            'start_date' => today()->subMonths(26),
            'next_action' => 'Agree on the date for the new checkout',
            'internal_notes' => 'Prefers a call before larger changes to the store.',
        ], ['Online store', 'Wholesale']);

        $owner = $this->contact($client, 'Eleni Marou', 'owner', ContactTitle::Owner, ContactRight::cases());
        $this->contact($client, 'Petros Vale', 'accounts', ContactTitle::Accountant, [
            ContactRight::ViewBilling, ContactRight::ViewInvoices,
        ]);

        $store = $this->website($client, 'Olive Grove store', 'olivegrove.example', [
            'woo_version' => '10.4', 'theme' => 'Custom block theme', 'cloudflare_enabled' => true,
            'cdn_provider' => 'Cloudflare', 'ssl_expires_at' => today()->addDays(48),
        ]);
        $wholesale = $this->website($client, 'Olive Grove wholesale', 'wholesale.olivegrove.example', [
            'woo_version' => '10.4', 'ssl_expires_at' => today()->addDays(48),
        ]);

        $plan = $this->service($client, $store, 'Online store care plan', [
            'name' => 'Care plan with 6 hours a month',
            'expiration_date' => today()->addMonths(7), 'billing_cycle' => BillingCycle::Monthly,
            'internal_cost' => 60, 'client_price' => 180,
            'maintenance_plan' => 'Online store', 'maintenance_included_hours' => 6, 'maintenance_used_hours' => 4,
            'maintenance_sla' => 'First answer within 4 working hours',
        ]);
        $wholesalePlan = $this->service($client, $wholesale, 'Wholesale store care plan', [
            'name' => 'Care plan with 4 hours a month',
            'expiration_date' => today()->addMonths(7), 'billing_cycle' => BillingCycle::Monthly,
            'internal_cost' => 40, 'client_price' => 100,
            'maintenance_plan' => 'Wholesale', 'maintenance_included_hours' => 4, 'maintenance_used_hours' => 1,
        ]);
        $this->at(33, $this->admin, function () use ($wholesalePlan): void {
            $wholesalePlan->update(['client_price' => 120]);
            $this->audit->recordChanges('service.price_changed', $wholesalePlan, $wholesalePlan->name, ['client_price']);
        });
        $this->service($client, $store, 'Web hosting', [
            'name' => 'Business hosting with 80 GB',
            'expiration_date' => today()->addDays(12), 'provider' => 'Example Hosting',
            'internal_cost' => 140, 'client_price' => 240,
            'hosting_package' => 'Business', 'hosting_server' => 'web-01', 'hosting_ip' => '192.0.2.10',
            'hosting_storage' => '80 GB',
        ]);
        $this->service($client, $store, 'Domain name', [
            'name' => 'olivegrove.example',
            'expiration_date' => today()->addDays(29), 'provider' => 'Example Registrar',
            'internal_cost' => 9, 'client_price' => 20, 'domain_registrar' => 'Example Registrar',
            'domain_nameservers' => "ns1.hosting.example\nns2.hosting.example", 'domain_dns_provider' => 'Cloudflare',
        ]);

        $checkout = $this->request($owner, $store, $plan, 'Checkout or payment problem', 6, Priority::Urgent, [
            'title' => 'Card payments fail for some customers',
            'description' => "Two customers told us this morning that the card form shows an error after the bank page.\n\nOther orders with the same method went through.",
            'url' => 'https://olivegrove.example/checkout',
        ]);
        $this->answer($checkout, $this->staff, 5, 'Thank you for the details. We can see both attempts in the log and are checking them with the payment provider.');
        $this->answer($checkout, $this->staff, 5, 'The callback address in the settings of the provider still points to the old domain. Check the other stores too.', internal: true);
        $this->answer($checkout, $owner, 4, 'Good to know. Can the customers try again today?');
        $this->move($checkout, TicketStatus::InProgress, $this->staff, 4);

        $gifts = $this->request($owner, $store, $plan, 'Products and categories', 2, Priority::Normal, [
            'title' => 'Gift boxes as a new category',
            'description' => 'We would like a category for gift boxes, with a note on delivery times at the top of the page.',
        ]);
        $this->answer($gifts, $this->staff, 1, 'We can have this ready within the week. Would you like the note in both languages?');
        $this->move($gifts, TicketStatus::WaitingClient, $this->staff, 1);

        $delivery = $this->request($owner, $store, $plan, 'Shipping problem', 41, Priority::High, [
            'title' => 'Wrong delivery cost for the islands',
            'description' => 'Orders to the islands show the price for the mainland.',
        ]);
        $this->answer($delivery, $this->admin, 40, 'The postcodes of the islands were missing from the shipping zone. We have added them and tested three orders.');
        $this->move($delivery, TicketStatus::Completed, $this->admin, 40);

        $this->task($client, $store, 'Move the card form to the new payment page', TaskStatus::InProgress, 3, visible: true);
        $this->task($client, $store, 'Compare the logs of the last ten failed payments', TaskStatus::Todo, -1);

        $this->maintenance($store, 9, 95, 'All updates were tested on the copy of the store first.', [
            MaintenanceCheck::BackupCreated, MaintenanceCheck::WordPressUpdated, MaintenanceCheck::WooCommerceUpdated,
            MaintenanceCheck::PluginsUpdated, MaintenanceCheck::CheckoutTested, MaintenanceCheck::SecurityScan,
        ]);
        $this->maintenance($store, 39, 70, null, [
            MaintenanceCheck::BackupCreated, MaintenanceCheck::PluginsUpdated, MaintenanceCheck::CheckoutTested,
            MaintenanceCheck::PerformanceChecked,
        ]);

        $this->invoice($client, 'DEMO-1041', 62, 300, InvoiceStatus::Paid);
        $this->invoice($client, 'DEMO-1058', 40, 300, InvoiceStatus::Overdue);
        $this->invoice($client, 'DEMO-1073', 8, 300, InvoiceStatus::Sent);
        $this->invoice($client, 'DEMO-1080', 0, 260, InvoiceStatus::Draft);

        $this->document($client, DocumentType::Agreement, 'Care plan agreement', 400);
        $this->document($client, DocumentType::MaintenanceReport, 'Maintenance report of last month', 9);

        $this->note($client, $this->admin, NoteVisibility::Shared, 11, 'The store will be in maintenance mode on Sunday from 06:00 to 06:30.');
        $this->note($client, $this->staff, NoteVisibility::Internal, 7, 'The owner is thinking about a second language for the wholesale store.');
        $this->note($client, $owner, NoteVisibility::Shared, 3, 'We are closed between Christmas and New Year. Please no larger changes in that week.');

        $this->at(10, $owner, fn () => Reminder::create([
            'created_by_user_id' => $owner->id,
            'owner_type' => ReminderOwner::Client,
            'client_id' => $client->id,
            'title' => 'Send the photographs of the gift boxes',
            'remind_at' => today()->addDays(14),
            'priority' => Priority::Normal,
        ]));
    }

    /** A guesthouse whose contact may not see prices or invoices. */
    private function blueShutter(): void
    {
        $client = $this->client('Blue Shutter Guesthouse', 'blueshutter.example', [
            'contact_name' => 'Daphne Holm',
            'vat_number' => 'EL000000002',
            'start_date' => today()->subMonths(14),
        ], ['Hospitality']);

        $desk = $this->contact($client, 'Daphne Holm', 'desk', ContactTitle::Employee, [
            ContactRight::ViewRequests, ContactRight::CreateRequests, ContactRight::ViewDocuments,
        ], locale: 'el');

        $website = $this->website($client, 'Blue Shutter', 'blueshutter.example', [
            'ssl_expires_at' => today()->addDays(120),
        ]);
        $plan = $this->service($client, $website, 'WordPress care plan', [
            'name' => 'Care plan with 24 hours a year',
            'expiration_date' => today()->addDays(6), 'internal_cost' => 200, 'client_price' => 480,
            'maintenance_plan' => 'WordPress', 'maintenance_included_hours' => 24, 'maintenance_used_hours' => 11,
        ]);

        $photos = $this->request($desk, $website, $plan, 'New feature or new content', 1, Priority::Normal, [
            'title' => 'New photographs for the double rooms',
            'description' => 'The rooms were painted. We can send twelve new photographs this week.',
        ]);
        $this->answer($photos, $this->staff, 0, 'Lovely. You can attach them here, five in one message.');

        $this->maintenance($website, 20, 45, 'The booking form was tested in both languages.', [
            MaintenanceCheck::BackupCreated, MaintenanceCheck::WordPressUpdated, MaintenanceCheck::FormsTested,
            MaintenanceCheck::SslChecked,
        ]);
        $this->invoice($client, 'DEMO-1062', 30, 480, InvoiceStatus::Paid);
        $this->document($client, DocumentType::HostingDocument, 'Access and responsibilities', 300);
    }

    private function clayAndKiln(): void
    {
        $client = $this->client('Clay and Kiln Ceramics', 'clayandkiln.example', [
            'contact_name' => 'Iris Moreau',
            'vat_number' => 'EL000000003',
            'start_date' => today()->subMonths(5),
        ], ['Online store']);

        $owner = $this->contact($client, 'Iris Moreau', 'hello', ContactTitle::Owner, ContactRight::cases());
        $store = $this->website($client, 'Clay and Kiln', 'clayandkiln.example', [
            'woo_version' => '10.4', 'status' => WebsiteStatus::Maintenance, 'ssl_expires_at' => today()->addDays(75),
        ]);
        $plan = $this->service($client, $store, 'Online store care plan', [
            'name' => 'Care plan with 36 hours a year',
            'expiration_date' => today()->addMonths(7), 'internal_cost' => 480, 'client_price' => 1080,
            'maintenance_plan' => 'Online store', 'maintenance_included_hours' => 36, 'maintenance_used_hours' => 9,
        ]);
        $this->service($client, $store, 'Plugin license', [
            'name' => 'Product filter plugin',
            'expiration_date' => today()->subDays(3), 'status' => ServiceStatus::Expired,
            'internal_cost' => 49, 'client_price' => 60, 'license_type' => 'One website',
        ]);

        $speed = $this->request($owner, $store, $plan, 'Speed and performance', 3, Priority::High, [
            'title' => 'Product pages are slow on phones',
            'description' => 'The pages with many photographs need several seconds on a phone.',
        ]);
        $this->move($speed, TicketStatus::Scheduled, $this->admin, 2);

        $this->task($client, $store, 'Serve the product photographs in smaller sizes', TaskStatus::Todo, 6, visible: true);
        $this->invoice($client, 'DEMO-1070', 12, 1080, InvoiceStatus::Sent);
    }

    /** Not a client yet. */
    private function northside(): void
    {
        $client = $this->client('Northside Dental', 'northsidedental.example', [
            'contact_name' => 'Jonas Weber',
            'status' => ClientStatus::Lead,
            'next_action' => 'Send the offer for the new website',
        ]);

        $this->note($client, $this->admin, NoteVisibility::Internal, 4, 'Wants online appointments. The current website was built in 2016.');
        $this->task($client, null, 'Write the offer for the new website', TaskStatus::InProgress, 2);
    }

    /**
     * Runs a step as if the given person had done it some days ago.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $step
     * @return TResult
     */
    private function at(int $daysAgo, User $actor, Closure $step): mixed
    {
        // Spread over the working day, in the order in which they happen.
        $this->steps[$daysAgo] = ($this->steps[$daysAgo] ?? 0) + 1;
        Carbon::setTestNow($daysAgo === 0 ? now() : now()->subDays($daysAgo)
            ->setTime(8, $daysAgo * 13 % 60)
            ->addMinutes(47 * $this->steps[$daysAgo]));
        Auth::setUser($actor);

        try {
            return $step();
        } finally {
            Carbon::setTestNow();
        }
    }

    private function account(string $name, string $email, Role $role, ?Client $client = null, string $locale = 'en'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $this->password,
            'locale' => $locale,
            'client_id' => $client?->id,
        ]);
        $user->markEmailAsVerified();

        return $user->assignRole($role);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $tags
     */
    private function client(string $name, string $domain, array $values, array $tags = []): Client
    {
        $client = Client::create([
            'company_name' => $name,
            'email' => "hello@{$domain}",
            'status' => ClientStatus::Active,
            'priority' => Priority::Normal,
            ...$values,
        ]);

        foreach ($tags as $tag) {
            $client->tags()->attach(Tag::query()->firstOrCreate(['name' => $tag]));
        }

        return $client;
    }

    /** @param  list<ContactRight>  $rights */
    private function contact(
        Client $client,
        string $name,
        string $mailbox,
        ContactTitle $title,
        array $rights,
        string $locale = 'en',
    ): User {
        $user = $this->account($name, Str::replace('hello@', "{$mailbox}@", $client->email), Role::Client, $client, $locale);

        $client->contacts()->create([
            'user_id' => $user->id,
            'contact_title' => $title,
            'is_primary' => $title === ContactTitle::Owner,
            ...array_fill_keys(array_column($rights, 'value'), true),
        ]);

        return $user;
    }

    /** @param  array<string, mixed>  $values */
    private function website(Client $client, string $name, string $domain, array $values): Website
    {
        return $client->websites()->create([
            'name' => $name,
            'domain' => $domain,
            'production_url' => "https://{$domain}",
            'staging_url' => "https://staging.{$domain}",
            'cms' => 'WordPress',
            'wp_version' => '7.0',
            'php_version' => '8.5',
            'hosting_provider' => 'Example Hosting',
            'server' => 'web-01',
            'server_ip' => '192.0.2.10',
            'ssl_provider' => "Let's Encrypt",
            'backup_provider' => 'Daily, kept for 30 days',
            'status' => WebsiteStatus::Active,
            ...$values,
        ]);
    }

    /** @param  array<string, mixed>  $values */
    private function service(Client $client, Website $website, string $type, array $values): Service
    {
        $service = Service::create([
            'client_id' => $client->id,
            'website_id' => $website->id,
            'service_type_id' => ServiceType::query()->where('name', $type)->sole()->id,
            'name' => $type,
            'start_date' => today()->subYear(),
            'billing_cycle' => BillingCycle::Yearly,
            'status' => ServiceStatus::Active,
            'auto_renewal' => true,
            ...array_intersect_key($values, array_flip((new Service)->getFillable())),
        ]);

        $this->details->sync($service, $values);

        return $service;
    }

    /** @param  array{title: string, description: string, url?: string}  $text */
    private function request(
        User $contact,
        Website $website,
        Service $service,
        string $category,
        int $daysAgo,
        Priority $priority,
        array $text,
    ): Ticket {
        return $this->at($daysAgo, $contact, fn (): Ticket => $this->openRequest->handle($contact, [
            ...$text,
            'website_id' => $website->id,
            'service_id' => $service->id,
            'ticket_category_id' => TicketCategory::query()
                ->where('service_type_id', $service->service_type_id)
                ->where('name', $category)
                ->sole()->id,
            'priority' => $priority,
        ]));
    }

    private function answer(Ticket $ticket, User $author, int $daysAgo, string $body, bool $internal = false): void
    {
        $type = match (true) {
            $internal => TicketMessageType::InternalNote,
            $author->isStaff() => TicketMessageType::StaffReply,
            default => TicketMessageType::ClientMessage,
        };

        $this->at($daysAgo, $author, fn () => $this->addMessage->handle($ticket, $author, $type, $body));
    }

    private function move(Ticket $ticket, TicketStatus $status, User $assignee, int $daysAgo): void
    {
        $this->at($daysAgo, $assignee, function () use ($ticket, $status, $assignee): void {
            $ticket->update([
                'status' => $status,
                'assigned_to_user_id' => $assignee->id,
                'resolved_at' => $status === TicketStatus::Completed ? now() : null,
            ]);

            Task::query()->whereBelongsTo($ticket, 'relatedTicket')->update([
                'assigned_to_user_id' => $assignee->id,
                'status' => match ($status) {
                    TicketStatus::InProgress => TaskStatus::InProgress,
                    TicketStatus::WaitingClient => TaskStatus::Waiting,
                    TicketStatus::Completed => TaskStatus::Completed,
                    default => TaskStatus::Todo,
                },
            ]);

            $this->activity->record($ticket->client_id, 'ticket.status', [
                'number' => $ticket->id,
                'title' => $ticket->title,
                'status' => "ticket.{$status->value}",
            ], $ticket, $ticket->website_id);
        });
    }

    private function task(
        Client $client,
        ?Website $website,
        string $title,
        TaskStatus $status,
        int $dueInDays,
        bool $visible = false,
    ): void {
        Task::create([
            'client_id' => $client->id,
            'website_id' => $website?->id,
            'title' => $title,
            'assigned_to_user_id' => $this->staff->id,
            'priority' => Priority::Normal,
            'status' => $status,
            'due_date' => today()->addDays($dueInDays),
            'client_visible' => $visible,
        ]);
    }

    /** @param  list<MaintenanceCheck>  $checks */
    private function maintenance(Website $website, int $daysAgo, int $minutes, ?string $note, array $checks): void
    {
        $this->at($daysAgo, $this->staff, function () use ($website, $minutes, $note, $checks): void {
            $log = MaintenanceLog::create([
                'website_id' => $website->id,
                'performed_by_user_id' => $this->staff->id,
                'performed_at' => today(),
                'duration_minutes' => $minutes,
                'notes_client' => $note,
            ]);

            $log->items()->createMany(array_map(fn (MaintenanceCheck $check) => ['item_key' => $check], $checks));

            $this->activity->record(
                $website->client_id,
                'maintenance.completed',
                ['domain' => $website->domain],
                $log,
                $website->id,
            );
        });
    }

    private function invoice(Client $client, string $number, int $daysAgo, int $net, InvoiceStatus $status): void
    {
        $this->at($daysAgo, $this->admin, function () use ($client, $number, $net, $status): void {
            $vat = $net * 0.24;

            $invoice = Invoice::create([
                'client_id' => $client->id,
                'invoice_number' => $number,
                'issue_date' => today(),
                'due_date' => today()->addDays(30),
                'subtotal' => $net,
                'vat_amount' => $vat,
                'total' => $net + $vat,
                'status' => $status,
                'pdf_file_id' => $this->file("{$number}.pdf", 'invoices')->id,
            ]);

            $this->audit->record('invoice.created', $invoice, $number, new: [
                'total' => $invoice->total,
                'status' => $status->value,
            ]);

            if (! $invoice->isDraft()) {
                $this->activity->record($client->id, 'invoice.issued', [
                    'number' => $number,
                    'amount' => $invoice->total,
                    'currency' => $invoice->currency,
                ], $invoice);
            }
        });
    }

    private function document(Client $client, DocumentType $type, string $description, int $daysAgo): void
    {
        $this->at($daysAgo, $this->admin, function () use ($client, $type, $description): void {
            $document = Document::create([
                'client_id' => $client->id,
                'type' => $type,
                'file_id' => $this->file(Str::slug($description).'.pdf', 'documents')->id,
                'description' => $description,
                'visible_to_client' => true,
                'uploaded_by_user_id' => $this->admin->id,
            ]);

            $this->activity->record($client->id, 'document.shared', ['name' => $description], $document);
        });
    }

    private function note(Client $client, User $author, NoteVisibility $visibility, int $daysAgo, string $body): void
    {
        $this->at($daysAgo, $author, fn () => Note::create([
            'client_id' => $client->id,
            'author_user_id' => $author->id,
            'visibility' => $visibility,
            'body' => $body,
        ]));
    }

    /** The same sample page behind every download of the demo. */
    private function file(string $name, string $directory): File
    {
        $sample = file_get_contents(database_path('seeders/demo/sample.pdf'));
        $key = "{$directory}/".Str::uuid().'.pdf';

        Storage::disk('local')->put($key, $sample);

        return File::create([
            'storage_disk' => 'local',
            'storage_key' => $key,
            'original_filename' => $name,
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($sample),
            'uploaded_by_user_id' => $this->admin->id,
        ]);
    }
}
