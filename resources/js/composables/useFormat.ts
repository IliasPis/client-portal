import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const DAY = 86_400_000;

/**
 * A day without a time ("2026-03-01") means that day everywhere. Parsed as it
 * is, it would be midnight in London and the evening before in New York.
 */
function parse(value: string): Date {
    return new Date(value.length === 10 ? `${value}T00:00` : value);
}

/** Calendar days from today, negative for days that have passed. */
export function daysUntil(value: string): number {
    const today = new Date();
    const date = parse(value);
    const midnight = (day: Date) => Date.UTC(day.getFullYear(), day.getMonth(), day.getDate());

    return (midnight(date) - midnight(today)) / DAY;
}

/** Dates, amounts and sizes the way they are written in the current language. */
export function useFormat() {
    const { locale } = useI18n();
    const tag = computed(() => (locale.value === 'el' ? 'el-GR' : 'en-GB'));

    const format = (value: string | null | undefined, options: Intl.DateTimeFormatOptions) =>
        value ? new Intl.DateTimeFormat(tag.value, options).format(parse(value)) : '–';

    return {
        date: (value: string | null | undefined) => format(value, { day: 'numeric', month: 'short', year: 'numeric' }),

        dateTime: (value: string | null | undefined) => format(value, { dateStyle: 'medium', timeStyle: 'short' }),

        fromToday: (value: string) =>
            new Intl.RelativeTimeFormat(tag.value, { numeric: 'auto' }).format(daysUntil(value), 'day'),

        money: (value: string | number | null | undefined, currency = 'EUR') =>
            value === null || value === undefined
                ? '–'
                : new Intl.NumberFormat(tag.value, { style: 'currency', currency }).format(Number(value)),

        fileSize: (bytes: number) =>
            new Intl.NumberFormat(tag.value, {
                style: 'unit',
                unit: bytes < 1_000_000 ? 'kilobyte' : 'megabyte',
                maximumFractionDigits: 1,
            }).format(bytes / (bytes < 1_000_000 ? 1_000 : 1_000_000)),
    };
}
