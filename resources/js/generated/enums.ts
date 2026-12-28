// Written by "php artisan portal:typescript". Do not edit.

export const enums = {
    billingCycle: ['monthly', 'quarterly', 'yearly', 'one_time'],
    clientStatus: ['lead', 'active', 'inactive', 'suspended', 'archived'],
    contactRight: ['can_view_billing', 'can_view_invoices', 'can_view_requests', 'can_view_documents', 'can_create_requests'],
    contactTitle: ['owner', 'accountant', 'marketing', 'employee', 'other'],
    documentType: ['contract', 'quote', 'proposal', 'technical_report', 'agreement', 'hosting_document', 'domain_document', 'maintenance_report', 'other'],
    invoiceStatus: ['draft', 'sent', 'paid', 'unpaid', 'overdue', 'cancelled'],
    maintenanceCheck: ['backup_created', 'wp_updated', 'woo_updated', 'plugins_updated', 'theme_updated', 'db_optimized', 'security_scan', 'malware_scan', 'broken_links_checked', 'forms_tested', 'checkout_tested', 'cache_cleared', 'performance_checked', 'ssl_checked', 'uptime_checked', 'other'],
    noteVisibility: ['internal', 'shared'],
    permission: ['clients.view', 'clients.manage', 'websites.manage', 'services.manage', 'services.costs', 'tickets.manage', 'tickets.internal', 'tasks.manage', 'notes.manage', 'reminders.manage', 'invoices.manage', 'documents.manage', 'maintenance.manage', 'settings.manage', 'audit.view'],
    priority: ['low', 'normal', 'high', 'urgent'],
    reminderOwner: ['staff', 'client'],
    reminderStatus: ['upcoming', 'completed', 'dismissed'],
    role: ['super_admin', 'admin', 'staff', 'client'],
    serviceCategory: ['hosting', 'domain', 'maintenance', 'license', 'other'],
    serviceStatus: ['active', 'pending', 'expired', 'cancelled'],
    taskStatus: ['todo', 'in_progress', 'blocked', 'waiting', 'completed', 'cancelled'],
    ticketMessageType: ['client_message', 'staff_reply', 'internal_note'],
    ticketStatus: ['new', 'open', 'in_progress', 'waiting_client', 'waiting_third_party', 'scheduled', 'completed', 'closed', 'cancelled'],
    websiteStatus: ['active', 'inactive', 'maintenance'],
} as const;

export type EnumName = keyof typeof enums;
export type EnumValue<Name extends EnumName> = (typeof enums)[Name][number];
