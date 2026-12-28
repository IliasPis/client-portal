# Architecture

The portal is one Laravel application with a Vue interface. Inertia connects the two: a controller returns the name of a page and its data, and the browser changes the page without a reload. There is no separate API, because the interface is the only thing that would call it.

## Two sides

Everybody signs in on the same page. `/dashboard` then leads to one of two areas:

| | Team | Client |
| --- | --- | --- |
| Address | `/admin/…` | `/portal/…` |
| Middleware | [`side.staff`](../app/Http/Middleware/EnsureStaffSide.php) | [`side.client`](../app/Http/Middleware/EnsureClientSide.php) |
| Controllers | [`Controllers/Admin`](../app/Http/Controllers/Admin) | [`Controllers/Client`](../app/Http/Controllers/Client) |
| Data | Models | [Resources](../app/Http/Resources/Client) that list every field by name |
| Pages | [`Pages/Admin`](../resources/js/Pages/Admin) | [`Pages/Client`](../resources/js/Pages/Client) |

A user with a `client_id` belongs to a client and can never reach the side of the team, whatever role the account has.

## Data

```mermaid
erDiagram
    CLIENT ||--o{ USER : "signs in as"
    USER ||--o| CLIENT_CONTACT : "has rights in"
    CLIENT ||--o{ WEBSITE : owns
    CLIENT ||--o{ SERVICE : buys
    WEBSITE ||--o{ SERVICE : "is covered by"
    SERVICE_TYPE ||--o{ SERVICE : describes
    SERVICE_TYPE ||--o{ TICKET_CATEGORY : offers
    WEBSITE ||--o{ MAINTENANCE_LOG : "is maintained in"
    CLIENT ||--o{ TICKET : opens
    TICKET ||--|{ TICKET_MESSAGE : contains
    TICKET ||--o{ TASK : creates
    CLIENT ||--o{ INVOICE : receives
    CLIENT ||--o{ DOCUMENT : shares
    CLIENT ||--o{ NOTE : has
    CLIENT ||--o{ REMINDER : has
    CLIENT ||--o{ ACTIVITY_LOG : "looks back on"
```

- A service has common columns and one row in the detail table of its category (hosting, domain, maintenance or license). [`ServiceDetailSynchronizer`](../app/Services/ServiceDetailSynchronizer.php) keeps the two together.
- Statuses, priorities and categories are PHP enums in [`app/Enums`](../app/Enums) and plain strings in the database.
- Clients, websites, services, requests, tasks, invoices and documents are removed softly. The team can clean up its own lists while the client keeps the history, or remove a record for both sides.

## Access

Two questions are answered in different places:

1. **What may a member of the team do?** Roles hold [permissions](../app/Enums/Permission.php) such as `invoices.manage`. Both are enums in the code and are copied to the database by a seeder.
2. **What may a person at a client see?** Every contact has five [rights](../app/Enums/ContactRight.php), for example to see invoices or to open requests. A new contact has none.

The rule for a contact is written once, as the scope `visibleTo()` of the model:

```php
// app/Models/Invoice.php
$query->where('client_id', $contact->client_id)
    ->where('status', '!=', InvoiceStatus::Draft)
    ->when(
        ! $contact->hasContactRight(ContactRight::ViewInvoices),
        fn (Builder $query) => $query->whereRaw('1 = 0'),
    );
```

Lists use the scope as a query. Policies ask the same scope whether it would list one particular record ([`FollowsVisibilityScope`](../app/Policies/Concerns/FollowsVisibilityScope.php)). A page, a download and a figure on the dashboard can therefore not disagree about the same invoice.

The interface receives a list `can` and uses it to draw or leave out links and buttons. It is a courtesy to the reader and never the check itself.

## A request from start to end

```mermaid
sequenceDiagram
    actor Contact
    participant Portal
    participant Queue
    actor Team
    Contact->>Portal: New request with files
    Note over Portal: One transaction: request, first message,<br>files, task, timeline
    Portal-->>Contact: Page of the request
    Portal->>Queue: Notices, after the commit
    Queue->>Team: Bell and email
    Queue->>Contact: Receipt
    Team->>Portal: Internal note
    Note over Portal: Nobody outside the team<br>learns about it
    Team->>Portal: Answer
    Queue->>Contact: Bell and email in their language
```

[`OpenRequest`](../app/Actions/OpenRequest.php) and [`AddTicketMessage`](../app/Actions/AddTicketMessage.php) hold these steps. They are classes of their own because both sides and the demo data use them. Everything that is used once stays in its controller.

## Events and languages

The timeline and the notifications store what happened and not a finished sentence:

```json
{ "event": "invoice.issued", "params": { "number": "DEMO-1073", "amount": "372.00", "currency": "EUR" } }
```

[`EventText`](../app/Support/EventText.php) writes the sentence when somebody reads it, with the amount, the date and the status in the language of the reader. One client can read Greek while the team reads English, and a changed text applies to old entries as well.

The texts of the server are in [`lang`](../lang), those of the interface in [`resources/js/lang`](../resources/js/lang). A test compares the languages, and `npm run texts` reports keys that are missing or no longer used.

## Files

[`FileUploadService`](../app/Services/FileUploadService.php) stores every upload on the private disk under a random name. The database knows the original name and to which message, document or invoice the file belongs. [`FileDownloadController`](../app/Http/Controllers/FileDownloadController.php) is the only way out and asks the policy of that record.

A stored file is not part of a database transaction, so the service looks after the difference: the file is deleted when the transaction fails, and a removed record deletes its file only after the commit.

## Renewals

`renewals:check` runs every morning. A service is announced 30, 14, 7 and 1 days before it expires. Each of these is a window and not a single day: after a missed night the next run sends what is due, and the unique key of `renewal_notices` keeps every notice from being sent twice.

## Interface

- [`Components/ui`](../resources/js/Components/ui) holds the basic elements, [`Components/shared`](../resources/js/Components/shared) the building blocks of the pages, and [`Components/staff`](../resources/js/Components/staff) the dialogs of the team.
- [`FormField`](../resources/js/Components/shared/FormField.vue) connects label, hint and error with the input, so that no form can forget it.
- Filters live in the address ([`useFilters`](../resources/js/composables/useFilters.ts)). A filtered list can be bookmarked, shared and reached with the back button.
- `php artisan portal:typescript` writes the enums and route names of the server into [`resources/js/generated`](../resources/js/generated). The workflow on GitHub fails when they are out of date.
- Pages and layouts are loaded when they are opened. The sign-in page does not load the menus of the application.

## Tests

The tests go through HTTP, as a browser would, and read what a page received. The folder [`tests/Feature/Access`](../tests/Feature/Access) is written from the side of the reader: another client, a contact without a right, a member of the team without a permission. They run on SQLite in seconds and on PostgreSQL in the workflow.
