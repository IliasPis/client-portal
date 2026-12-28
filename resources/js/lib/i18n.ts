import el from '@/lang/el.json';
import en from '@/lang/en.json';
import type { Locale } from '@/types';
import { createI18n } from 'vue-i18n';

export const i18n = createI18n({
    legacy: false,
    locale: 'en',
    fallbackLocale: 'en',
    messages: { en, el },
});

/** The server decides which language applies, the interface follows. */
export function setLocale(locale: Locale) {
    i18n.global.locale.value = locale;
    document.documentElement.lang = locale;
}

/** Every language by its own name, for people who cannot read the current one. */
export function languageName(locale: Locale): string {
    return new Intl.DisplayNames([locale], { type: 'language' }).of(locale) ?? locale;
}
