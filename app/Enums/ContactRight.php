<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * What one contact of a client may see and do. Every value is a column of
 * client_contacts. Policies, list queries, the dashboard, the navigation
 * and the notifications all ask for a right through this enum, so a right
 * cannot be respected on one page and forgotten on another.
 */
enum ContactRight: string
{
    /** Prices of services and the outstanding balance. */
    case ViewBilling = 'can_view_billing';
    case ViewInvoices = 'can_view_invoices';
    /** The requests of the whole company, not only the contact's own. */
    case ViewRequests = 'can_view_requests';
    case ViewDocuments = 'can_view_documents';
    case CreateRequests = 'can_create_requests';

    /**
     * The right a contact needs before an event may reach them, in the
     * activity list or as a notification. Null means every contact.
     */
    public static function forEvent(string $event): ?self
    {
        return match (Str::before($event, '.')) {
            'ticket', 'task' => self::ViewRequests,
            'invoice' => self::ViewInvoices,
            'document' => self::ViewDocuments,
            default => null,
        };
    }

    /** @return list<string> */
    public static function columns(): array
    {
        return array_column(self::cases(), 'value');
    }
}
