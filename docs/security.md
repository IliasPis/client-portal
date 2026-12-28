# Security

The portal holds the invoices, contracts and technical details of several companies. The first rule is that no company sees anything of another one. The second is that notes, costs and drafts of the team stay with the team.

| Risk | Measure | Test |
| --- | --- | --- |
| A contact opens a record of another client by changing the address | Policies ask the scope `visibleTo()` of the model | [`ClientIsolationTest`](../tests/Feature/Access/ClientIsolationTest.php) |
| A colleague at the client sees more than intended | Five rights per contact, all off for a new one | [`ContactRightsTest`](../tests/Feature/Access/ContactRightsTest.php) |
| Internal notes, costs or drafts reach the browser of a client | The client side sends resources with named fields and never a model | [`InternalDataTest`](../tests/Feature/Access/InternalDataTest.php) |
| A form names a website or a service of somebody else | Every id is checked against the client it has to belong to | [`ClientIsolationTest`](../tests/Feature/Access/ClientIsolationTest.php) |
| A file is found by guessing its address | Private disk, random names, one download route with a policy | [`DocumentTest`](../tests/Feature/Admin/DocumentTest.php) |
| A dangerous upload | A list of allowed types, judged by the content; downloads are never shown inside the page | [`TicketFlowTest`](../tests/Feature/TicketFlowTest.php) |
| Passwords travel by email or phone | Nobody sets a password for somebody else. A new contact receives a link that works once and for a week | [`InvitationTest`](../tests/Feature/Auth/InvitationTest.php) |
| Passwords are guessed | Five attempts, then a pause. In production at least twelve characters that appear in no known leak; only the first five characters of a hash leave the server for that check | [`AuthenticationTest`](../tests/Feature/Auth/AuthenticationTest.php) |
| The forms reveal who has an account | The same answer for known and unknown addresses | [`PasswordResetTest`](../tests/Feature/Auth/PasswordResetTest.php) |
| A person leaves and is still signed in | Deactivating an account ends its open sessions with the next click. A new password signs out every other device | [`AuthenticationTest`](../tests/Feature/Auth/AuthenticationTest.php) |
| Text of a user runs as code | Vue and Blade escape all output, `v-html` is forbidden by the linter, and the content security policy allows only scripts of the portal | [`SecurityHeadersTest`](../tests/Feature/SecurityHeadersTest.php) |
| A title becomes a link in an email | Text in emails is encoded | [`NotificationTest`](../tests/Feature/NotificationTest.php) |
| Somebody changes access, a price or an invoice | The audit log records who, when, from which address, and the values before and after. Entries cannot be changed or deleted in the application | [`AuditLogTest`](../tests/Feature/AuditLogTest.php) |

## Accounts

There is no public sign-up. Accounts of the team are created on the command line, where the password is asked for and never accepted as an argument:

```bash
php artisan portal:staff
```

The demo accounts exist only when `APP_ENV` is `local`, with a password that is random for every run.

## Dependencies

The workflow runs `composer audit` and `npm audit` for every change. Install scripts of npm packages are switched off in `.npmrc`.

## Reporting a problem

Please use [private vulnerability reporting](https://github.com/IliasPis/client-portal/security/advisories/new) on GitHub instead of a public issue.
