import type { Ability } from '@/types';
import {
    Bell,
    CheckSquare,
    FileText,
    Globe,
    LayoutDashboard,
    MessageSquare,
    PackageCheck,
    Receipt,
    ScrollText,
    Settings,
    StickyNote,
    Users,
} from '@lucide/vue';
import type { Component } from 'vue';
import type { RouteList } from 'ziggy-js';

export interface NavigationItem {
    label: string;
    route: keyof RouteList;
    icon: Component;
    /** Without this right the server refuses the page, so no link is drawn. */
    needs?: Ability;
}

export const staffNavigation: NavigationItem[] = [
    { label: 'navigation.dashboard', route: 'admin.dashboard', icon: LayoutDashboard },
    { label: 'navigation.clients', route: 'admin.clients.index', icon: Users, needs: 'clients.view' },
    { label: 'navigation.websites', route: 'admin.websites.index', icon: Globe, needs: 'websites.manage' },
    { label: 'navigation.services', route: 'admin.services.index', icon: PackageCheck, needs: 'services.manage' },
    { label: 'navigation.requests', route: 'admin.tickets.index', icon: MessageSquare, needs: 'tickets.manage' },
    { label: 'navigation.tasks', route: 'admin.tasks.index', icon: CheckSquare, needs: 'tasks.manage' },
    { label: 'navigation.reminders', route: 'admin.reminders.index', icon: Bell, needs: 'reminders.manage' },
    { label: 'navigation.invoices', route: 'admin.invoices.index', icon: Receipt, needs: 'invoices.manage' },
    { label: 'navigation.documents', route: 'admin.documents.index', icon: FileText, needs: 'documents.manage' },
    { label: 'navigation.settings', route: 'admin.settings.serviceTypes', icon: Settings, needs: 'settings.manage' },
    { label: 'navigation.auditLog', route: 'admin.auditLog', icon: ScrollText, needs: 'audit.view' },
];

export const clientNavigation: NavigationItem[] = [
    { label: 'navigation.dashboard', route: 'client.dashboard', icon: LayoutDashboard },
    { label: 'navigation.websites', route: 'client.websites.index', icon: Globe },
    { label: 'navigation.services', route: 'client.services.index', icon: PackageCheck },
    { label: 'navigation.requests', route: 'client.requests.index', icon: MessageSquare },
    { label: 'navigation.tasks', route: 'client.tasks.index', icon: CheckSquare, needs: 'can_view_requests' },
    { label: 'navigation.invoices', route: 'client.invoices.index', icon: Receipt, needs: 'can_view_invoices' },
    { label: 'navigation.documents', route: 'client.documents.index', icon: FileText, needs: 'can_view_documents' },
    { label: 'navigation.notes', route: 'client.notes.index', icon: StickyNote },
    { label: 'navigation.reminders', route: 'client.reminders.index', icon: Bell },
];
