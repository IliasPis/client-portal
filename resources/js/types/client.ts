import type { EnumValue } from '@/generated/enums';
import type { StoredFile } from '@/types';

/* What the pages of the clients receive, see App\Http\Resources\Client. */

export interface Person {
    name: string;
    team: boolean;
}

export interface ClientService {
    id: number;
    name: string;
    type: string;
    website: string | null;
    start_date: string | null;
    expiration_date: string | null;
    billing_cycle: EnumValue<'billingCycle'>;
    /** Missing for contacts without the right "can_view_billing". */
    price?: string | null;
    auto_renewal: boolean;
    status: EnumValue<'serviceStatus'>;
    notes: string | null;
}

export interface ClientMaintenanceLog {
    id: number;
    performed_at: string;
    duration_minutes: number | null;
    notes: string | null;
    items: EnumValue<'maintenanceCheck'>[];
}

export interface ClientWebsite {
    id: number;
    name: string;
    domain: string;
    production_url: string | null;
    status: EnumValue<'websiteStatus'>;
    cms: string | null;
    hosting_provider: string | null;
    ssl_provider: string | null;
    ssl_expires_at: string | null;
    notes: string | null;
}

export interface Message {
    id: number;
    body: string;
    type: EnumValue<'ticketMessageType'>;
    author: Person | null;
    files: StoredFile[];
    created_at: string;
}

export interface ClientRequest {
    id: number;
    title: string;
    status: EnumValue<'ticketStatus'>;
    priority: EnumValue<'priority'>;
    url: string | null;
    website: string | null;
    category: string | null;
    created_at: string;
}

export interface ClientTask {
    id: number;
    title: string;
    description: string | null;
    website: string | null;
    priority: EnumValue<'priority'>;
    status: EnumValue<'taskStatus'>;
    due_date: string | null;
}

export interface ClientNote {
    id: number;
    body: string;
    website: string | null;
    author: Person | null;
    created_at: string;
}

export interface ClientReminder {
    id: number;
    title: string;
    description: string | null;
    remind_at: string;
    status: EnumValue<'reminderStatus'>;
}

export interface ClientDocument {
    id: number;
    type: EnumValue<'documentType'>;
    description: string | null;
    website: string | null;
    file: StoredFile;
    created_at: string;
}

export interface ClientInvoice {
    id: number;
    invoice_number: string;
    issue_date: string;
    due_date: string | null;
    subtotal: string;
    vat_amount: string;
    total: string;
    currency: string;
    status: EnumValue<'invoiceStatus'>;
    website: string | null;
    pdf: StoredFile | null;
}
