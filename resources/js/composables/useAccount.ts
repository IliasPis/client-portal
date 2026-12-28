import type { Ability } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** The signed-in person. Only for pages behind the sign-in. */
export function useAccount() {
    const page = usePage();
    const account = computed(() => page.props.auth!);

    /** Decides what is drawn. The server checks every request on its own. */
    const can = (ability: Ability) => account.value.can.includes(ability);

    return { account, can };
}
