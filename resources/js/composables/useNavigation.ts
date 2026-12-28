import { useAccount } from '@/composables/useAccount';
import { clientNavigation, staffNavigation } from '@/lib/navigation';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { route } from 'ziggy-js';

export function useNavigation() {
    const page = usePage();
    const { account, can } = useAccount();

    return computed(() => {
        const path = page.url.split('?')[0];
        const items = account.value.side === 'staff' ? staffNavigation : clientNavigation;

        return items
            .filter((item) => !item.needs || can(item.needs))
            .map((item) => {
                const href = route(item.route, undefined, false);

                return { ...item, href, active: path === href || path.startsWith(`${href}/`) };
            });
    });
}
