import '../css/app.css';

import { i18n, setLocale } from '@/lib/i18n';
import { appName } from '@/lib/utils';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { createApp, h, type DefineComponent } from 'vue';

// The sign-in page does not have to load the menus of the application.
const layoutOf = (page: string) =>
    page.startsWith('Auth/') || page === 'Error'
        ? import('@/Layouts/GuestLayout.vue')
        : import('@/Layouts/AppLayout.vue');

/** A rejected form shows its first error, also when it lies above the visible part of a dialog. */
function focusFirstError() {
    const form = document.querySelector('[role=dialog]') ?? document;

    form.querySelector<HTMLElement>('[aria-invalid=true]')?.focus();
}

const pages = import.meta.glob<{ default: DefineComponent }>('./Pages/**/*.vue');

void createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),

    async resolve(name) {
        const [page, layout] = await Promise.all([pages[`./Pages/${name}.vue`](), layoutOf(name)]);
        page.default.layout = layout.default;

        return page.default;
    },

    setup({ el, App, props, plugin }) {
        setLocale(props.initialPage.props.locale);
        router.on('success', ({ detail }) => setLocale(detail.page.props.locale));
        router.on('error', () => setTimeout(focusFirstError));

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(i18n)
            .mount(el);
    },

    progress: { color: 'var(--highlight)' },
});
