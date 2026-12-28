import type { EnumValue } from '@/generated/enums';

/** Mirrors App\Http\Middleware\HandleInertiaRequests. */
export interface SharedProps {
    [key: string]: unknown;
    auth: Account | null;
    locale: Locale;
    locales: Locale[];
    unreadNotifications: number;
}

export type Locale = 'en' | 'el';

export interface Account {
    id: number;
    name: string;
    email: string;
    side: 'staff' | 'client';
    can: Ability[];
}

export type Ability = EnumValue<'permission'> | EnumValue<'contactRight'>;

export interface Paginated<Item> {
    data: Item[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

/** A record of another table, reduced to what a link or a list needs. */
export interface Named {
    id: number;
    name: string;
}

export interface ClientOption {
    id: number;
    company_name: string;
}

export interface WebsiteOption {
    id: number;
    client_id: number;
    domain: string;
}

export interface StoredFile {
    id: number;
    name: string;
    size: number;
}
