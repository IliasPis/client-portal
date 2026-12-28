import { router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { reactive, watch } from 'vue';
import { route, type RouteList } from 'ziggy-js';

/** Every filter has a value in the form, and an empty one means "all". */
type Choices<Filters> = { [Name in keyof Filters]-?: Filters[Name] | '' };

/**
 * Filters of a list. They live in the address, so a filtered list survives a
 * reload and can be sent to a colleague.
 */
export function useFilters<Filters extends object>(
    routeName: keyof RouteList,
    current: Filters,
    names: (keyof Filters & string)[],
): Choices<Filters> {
    const filters = reactive(Object.fromEntries(names.map((name) => [name, current[name] ?? '']))) as Record<
        string,
        string
    >;

    function apply() {
        const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));

        router.get(route(routeName), query, { preserveState: true, preserveScroll: true, replace: true });
    }

    // Typing waits for a pause, a choice applies at once.
    watchDebounced(() => filters.search, apply, { debounce: 300 });
    watch(
        names.filter((name) => name !== 'search').map((name) => () => filters[name]),
        apply,
    );

    return filters as Choices<Filters>;
}
