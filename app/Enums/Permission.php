<?php

namespace App\Enums;

/** Permissions of the staff side. App\Enums\Role says who holds which. */
enum Permission: string
{
    case ViewClients = 'clients.view';
    case ManageClients = 'clients.manage';
    case ManageWebsites = 'websites.manage';
    case ManageServices = 'services.manage';
    /** What a service costs the team, next to the price of the client. */
    case ViewServiceCosts = 'services.costs';
    case ManageTickets = 'tickets.manage';
    case ReadInternalMessages = 'tickets.internal';
    case ManageTasks = 'tasks.manage';
    case ManageNotes = 'notes.manage';
    case ManageReminders = 'reminders.manage';
    case ManageInvoices = 'invoices.manage';
    case ManageDocuments = 'documents.manage';
    case ManageMaintenance = 'maintenance.manage';
    case ManageSettings = 'settings.manage';
    case ViewAuditLog = 'audit.view';
}
