<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import EmptyState from '@/Components/shared/EmptyState.vue';
import { useFormat } from '@/composables/useFormat';

defineProps<{
    entries: {
        id: number;
        text: string;
        actor: string | null;
        created_at: string;
        url?: string | null;
        /** Shown in front of the text, when the list covers several clients. */
        client?: string;
    }[];
}>();

const { t } = useI18n();
const { dateTime } = useFormat();
</script>

<template>
    <EmptyState v-if="entries.length === 0" :text="t('activity.empty')" />
    <ol v-else class="px-5 py-2 text-sm">
        <li v-for="entry in entries" :key="entry.id" class="relative border-l py-2.5 pl-5">
            <span class="absolute top-4 -left-[5px] size-[9px] rounded-full border-2 border-card bg-muted-foreground" />
            <p>
                <span v-if="entry.client" class="font-medium">{{ entry.client }}: </span>
                <Link v-if="entry.url" :href="entry.url" class="hover:underline">{{ entry.text }}</Link>
                <template v-else>{{ entry.text }}</template>
            </p>
            <p class="mt-0.5 text-xs text-muted-foreground">
                {{ entry.actor ?? t('activity.system') }} ·
                <time :datetime="entry.created_at">{{ dateTime(entry.created_at) }}</time>
            </p>
        </li>
    </ol>
</template>
