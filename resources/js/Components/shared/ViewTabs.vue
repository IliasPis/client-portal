<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route, type RouteList } from 'ziggy-js';

/** Links between the views of one list, such as open, mine and all. */
defineProps<{
    list: 'requests' | 'tasks' | 'reminders';
    routeName: keyof RouteList;
    views: string[];
    current: string;
}>();

const { t } = useI18n();
</script>

<template>
    <nav :aria-label="t('views.label')" class="mb-4 overflow-x-auto">
        <ul class="flex w-max gap-1 rounded-lg bg-muted p-1 text-sm">
            <li v-for="view in views" :key="view">
                <Link
                    :href="route(routeName, { view })"
                    :aria-current="view === current ? 'page' : undefined"
                    class="block rounded-md px-3 py-1.5 font-medium text-muted-foreground hover:text-foreground aria-[current=page]:bg-card aria-[current=page]:text-foreground aria-[current=page]:shadow-sm"
                    preserve-scroll
                >
                    {{ t(`views.${list}.${view}`) }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
