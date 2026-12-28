<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import type { ClientWebsite } from '@/types/client';

defineProps<{ websites: (ClientWebsite & { services_count: number; open_requests_count: number })[] }>();

const { t } = useI18n();
</script>

<template>
    <PageHeader :title="t('navigation.websites')" />

    <EmptyState v-if="websites.length === 0" class="rounded-xl border bg-card" :text="t('websites.empty')" />
    <ul v-else class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <li
            v-for="website in websites"
            :key="website.id"
            class="relative rounded-xl border bg-card p-5 hover:border-primary"
        >
            <div class="flex items-start justify-between gap-3">
                <h2 class="min-w-0 text-lg font-semibold tracking-tight wrap-anywhere">
                    <Link :href="route('client.websites.show', website.id)" class="after:absolute after:inset-0">{{
                        website.domain
                    }}</Link>
                </h2>
                <StatusBadge kind="websiteStatus" :value="website.status" />
            </div>
            <p class="mt-1 text-sm text-muted-foreground">{{ website.name }}</p>
            <p class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                <span>{{ t('websites.services', website.services_count) }}</span>
                <span>{{ t('websites.openRequests', website.open_requests_count) }}</span>
            </p>
        </li>
    </ul>
</template>
