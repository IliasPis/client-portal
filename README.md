# Client Portal

A web agency and its clients work in one place: requests and answers, tasks, websites with their maintenance history, services with renewal dates, invoices and documents. The team sees everything it needs to run the business. Each client sees their own part of it, and each person at a client sees only what that person may see.

![The overview of the team with open requests, open tasks and key figures](docs/images/staff-dashboard.webp)

This is the public edition of the **Weberry Client Portal**, an in-house product of Weberry, the web development business I founded in 2022. The product is still in development.

**My role:** Full Stack Developer, from the concept and the specification to architecture, development and testing.

The public edition was prepared from the private code base in December 2026. It has a neutral brand, invented companies and a history that starts with the publication. The tests and the documentation were extended for it.

## What it does

| For the team | For the client |
| --- | --- |
| Clients with contacts, tags, notes and one timeline | An overview with open requests, the next renewal and the open amount |
| Websites with technical details and maintenance records | Their websites, and what was done in each maintenance |
| Services with cost, price, renewal date and category details | Their services, with prices when the person may see them |
| Requests with a conversation, internal notes, priority and assignment | New requests with files, and the answers of the team |
| Tasks, created by hand or by a request | The tasks the team shares with them |
| Invoices with PDF, from draft to paid | Their invoices, as soon as they are no longer a draft |
| Documents, reminders and renewal notices | Documents, shared notes and their own reminders |
| Settings, search and an audit log for access, prices and invoices | Email preferences for each topic |

The interface and every email are available in English and Greek, in a light and a dark theme, and on phones.

| | |
| --- | --- |
| ![A client with contacts, websites, services and activity](docs/images/staff-client.webp) | ![A request with the conversation and an internal note](docs/images/staff-request.webp) |
| ![The overview a client sees](docs/images/client-dashboard.webp) | ![The services of all clients in the dark theme](docs/images/staff-services-dark.webp) |

![The client side on a phone, in Greek](docs/images/phones.webp)

## How it is built

Laravel 13 and PHP 8.4 on the server, Vue 3 and TypeScript in the browser, connected by Inertia: the application has routes, controllers and policies like any Laravel application, and pages that change without a reload. PostgreSQL in production, SQLite for a first look.

```mermaid
flowchart LR
    subgraph Browser
        Page[Vue page]
    end
    subgraph Laravel
        direction LR
        Guard[Middleware<br>session, side, language] --> Request[Form request<br>validation]
        Request --> Policy[Policy<br>permission or right]
        Policy --> Action[Controller or action<br>one transaction]
    end
    Page -- Inertia --> Guard
    Action -- props --> Page
    Action --> DB[(PostgreSQL)]
    Action --> Files[(Private files)]
    Action -- after commit --> Queue[[Queue]]
    Queue --> Mail[Email in the<br>language of the reader]
    Schedule([Daily schedule]) --> Renewals[Renewal check] --> Queue
```

## Where to start reading

| Topic | Code | Tests |
| --- | --- | --- |
| **Who may see what.** One scope per model answers it for lists, single pages, downloads and figures | [`Ticket::visibleTo`](app/Models/Ticket.php), [`FollowsVisibilityScope`](app/Policies/Concerns/FollowsVisibilityScope.php), [`ContactRight`](app/Enums/ContactRight.php) | [`Access`](tests/Feature/Access) |
| **Opening a request.** Conversation, files, task, timeline and notices are saved together or not at all | [`OpenRequest`](app/Actions/OpenRequest.php), [`AddTicketMessage`](app/Actions/AddTicketMessage.php) | [`TicketFlowTest`](tests/Feature/TicketFlowTest.php) |
| **Renewal notices.** Sent once each, also after a missed night | [`CheckRenewals`](app/Console/Commands/CheckRenewals.php) | [`RenewalCheckTest`](tests/Feature/RenewalCheckTest.php) |
| **Events in two languages.** Stored as key and values, written when somebody reads them | [`EventText`](app/Support/EventText.php) | [`NotificationTest`](tests/Feature/NotificationTest.php) |
| **Files.** Private storage, one way out, and it asks the policy | [`FileUploadService`](app/Services/FileUploadService.php), [`FileDownloadController`](app/Http/Controllers/FileDownloadController.php) | [`InternalDataTest`](tests/Feature/Access/InternalDataTest.php) |
| **Types from the server.** Enums and route names are generated, so a new status does not compile until it has a colour | [`portal:typescript`](app/Console/Commands), [`StatusBadge.vue`](resources/js/Components/shared/StatusBadge.vue) | Type check in the [workflow](.github/workflows/checks.yml) |

More in the documentation:

- [Architecture](docs/architecture.md): data model, access, events, files and the interface
- [Security](docs/security.md): what is protected, how, and where it is tested
- [Decisions](docs/decisions.md): the choices that shaped the code, with their price
- [Deployment](docs/deployment.md): containers, settings, first account, backups

## Run it

PHP 8.4 with `intl`, Composer and Node.js 24 are enough.

```bash
git clone https://github.com/IliasPis/client-portal.git
cd client-portal
composer setup
composer dev
```

`composer setup` creates a SQLite database with four invented clients and prints the demo accounts with a random password. The portal then answers on <http://localhost:8000>. Emails are written to `storage/logs`.

Sign in as `admin@portal.example` for the team and as `owner@olivegrove.example` for a client. `accounts@olivegrove.example` belongs to the same client and may see only invoices.

## Checks

| | |
| --- | --- |
| `composer test` | 144 feature tests, on SQLite in memory |
| `composer lint` | PHP code style |
| `npm run types` | TypeScript in strict mode, in the templates too |
| `npm run lint` | ESLint with rules for Vue and accessibility |
| `npm run texts` | Missing and unused texts of the interface |

GitHub runs all of them for every change, the tests on PostgreSQL as well, and starts the containers once.

## Licence

Copyright © 2026 Ilias Pisanos. The code is published so that it can be read and tried. See [LICENSE](LICENSE) for what that includes and [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) for the parts that come from others.
