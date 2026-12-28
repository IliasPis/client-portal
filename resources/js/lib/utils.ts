import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export const appName =
    document.querySelector<HTMLMetaElement>('meta[name="application-name"]')?.content ?? 'Client Portal';
