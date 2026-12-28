import type { EnumValue } from '@/generated/enums';
import type { ClientOption, Named } from '@/types';

/*
 * What the pages of the team receive. These are the models of the server as
 * Laravel serialises them: column names, relations in snake case, dates as
 * "2026-03-01" and amounts as strings.
 */

type Priority = EnumValue<'priority'>;

export interface Tag {
    id: number;
    name: string;
}

export interface FileRecord {
    id: number;
    original_filename: string;
    size_bytes: number;
}

export interface ContactRecord extends Record<EnumValue<'contactRight'>, boolean> {
    id: number;
    contact_title: EnumValue<'contactTitle'>;
    is_primary: boolean;
    user: Named & {
        email: string;
        locale: 'en' | 'el';
        is_active: boolean;
        email_verified_at: string | null;
        last_login_at: string | null;
    };
}

export interface ClientRecord extends ClientOption {
    contact_name: string | null;
    vat_number: string | null;
    tax_office: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
    billing_email: string | null;
    technical_email: string | null;
    status: EnumValue<'clientStatus'>;
    priority: Priority;
    start_date: string | null;
    next_action: string | null;
    internal_notes: string | null;
    client_visible_notes: string | null;
}

export interface WebsiteRecord {
    id: number;
    client_id: number;
    name: string;
    domain: string;
    production_url: string | null;
    staging_url: string | null;
    cms: string | null;
    wp_version: string | null;
    woo_version: string | null;
    theme: string | null;
    hosting_provider: string | null;
    hosting_package: string | null;
    server: string | null;
    server_ip: string | null;
    php_version: string | null;
    database_name: string | null;
    cdn_provider: string | null;
    cloudflare_enabled: boolean;
    ssl_provider: string | null;
    ssl_expires_at: string | null;
    analytics_id: string | null;
    search_console: string | null;
    smtp_provider: string | null;
    backup_provider: string | null;
    status: EnumValue<'websiteStatus'>;
    internal_notes: string | null;
    client_visible_notes: string | null;
}

export interface ServiceType extends Named {
    category: EnumValue<'serviceCategory'>;
}

export interface TicketCategory extends Named {
    creates_task: boolean;
    is_active: boolean;
}

export interface ServiceRecord extends Named {
    client_id: number;
    website_id: number | null;
    service_type_id: number;
    provider: string | null;
    start_date: string | null;
    expiration_date: string | null;
    billing_cycle: EnumValue<'billingCycle'>;
    /** Missing for people without the permission "services.costs". */
    internal_cost?: string | null;
    client_price: string | null;
    auto_renewal: boolean;
    status: EnumValue<'serviceStatus'>;
    notes_internal: string | null;
    notes_client: string | null;
    service_type: ServiceType;
    hosting_detail?: Record<'package' | 'server' | 'ip' | 'storage', string | null> | null;
    domain_detail?: Record<'registrar' | 'nameservers' | 'dns_provider', string | null> | null;
    maintenance_detail?: {
        plan: string | null;
        included_hours: number | null;
        used_hours: number | null;
        sla: string | null;
    } | null;
    license_detail?: {
        license_type: string | null;
        purchased_by: 'us' | 'client';
        license_status: string | null;
    } | null;
}

export interface TicketRecord {
    id: number;
    title: string;
    status: EnumValue<'ticketStatus'>;
    priority: Priority;
    created_at: string;
}

export interface TaskRecord {
    id: number;
    client_id: number | null;
    website_id: number | null;
    title: string;
    description: string | null;
    assigned_to_user_id: number | null;
    priority: Priority;
    status: EnumValue<'taskStatus'>;
    due_date: string | null;
    client_visible: boolean;
    assigned_to: Named | null;
}

export interface ReminderRecord {
    id: number;
    title: string;
    description: string | null;
    remind_at: string;
    priority: Priority;
    status: EnumValue<'reminderStatus'>;
    owner_type: EnumValue<'reminderOwner'>;
    assigned_to: Named | null;
}

export interface NoteRecord {
    id: number;
    body: string;
    visibility: EnumValue<'noteVisibility'>;
    created_at: string;
    author: (Named & { client_id: number | null }) | null;
    website?: { id: number; domain: string } | null;
}

export interface InvoiceRecord {
    id: number;
    client_id: number;
    invoice_number: string;
    issue_date: string;
    due_date: string | null;
    subtotal: string;
    vat_amount: string;
    total: string;
    currency: string;
    status: EnumValue<'invoiceStatus'>;
}

export interface DocumentRecord {
    id: number;
    type: EnumValue<'documentType'>;
    description: string | null;
    visible_to_client: boolean;
    created_at: string;
    file: FileRecord;
    uploaded_by: Named | null;
}

export interface ActivityRecord {
    id: number;
    description: string;
    client_visible: boolean;
    created_at: string;
    actor: Named | null;
}

export interface MaintenanceRecord {
    id: number;
    performed_at: string;
    duration_minutes: number | null;
    notes_internal: string | null;
    notes_client: string | null;
    client_visible: boolean;
    performed_by: Named | null;
    items: { id: number; item_key: EnumValue<'maintenanceCheck'> }[];
}
