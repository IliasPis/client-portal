<script setup lang="ts" generic="Item">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { Paginated } from '@/types';

const props = defineProps<{ list: Paginated<Item> }>();

const { t } = useI18n();

// Laravel puts "previous" and "next" around the numbered links.
const previous = computed(() => props.list.links[0]?.url);
const next = computed(() => props.list.links.at(-1)?.url);
const numbers = computed(() => props.list.links.slice(1, -1));

const box = 'grid h-9 min-w-9 place-items-center rounded-md px-2 text-sm';
</script>

<template>
    <nav
        v-if="list.last_page > 1"
        :aria-label="t('pagination.label')"
        class="mt-4 flex flex-wrap items-center justify-between gap-3"
    >
        <p class="text-sm text-muted-foreground">
            {{ t('pagination.position', { page: list.current_page, pages: list.last_page, total: list.total }) }}
        </p>
        <ul class="flex items-center gap-1">
            <li v-if="previous">
                <Link :href="previous" :class="[box, 'hover:bg-accent']" :aria-label="t('pagination.previous')">
                    <ChevronLeft class="size-4" />
                </Link>
            </li>
            <li v-for="(link, index) in numbers" :key="index" class="hidden sm:block">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    :aria-current="link.active ? 'page' : undefined"
                    :class="[box, link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-accent']"
                >
                    {{ link.label }}
                </Link>
                <span v-else :class="[box, 'text-muted-foreground']">…</span>
            </li>
            <li v-if="next">
                <Link :href="next" :class="[box, 'hover:bg-accent']" :aria-label="t('pagination.next')">
                    <ChevronRight class="size-4" />
                </Link>
            </li>
        </ul>
    </nav>
</template>
