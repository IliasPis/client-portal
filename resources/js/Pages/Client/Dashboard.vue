<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import ActivityList from '@/Components/shared/ActivityList.vue';
import FigureStrip from '@/Components/shared/FigureStrip.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import { Button } from '@/Components/ui/button';
import { useAccount } from '@/composables/useAccount';
import { useFormat } from '@/composables/useFormat';
import type { Person } from '@/types/client';

const props = defineProps<{
    /** "outstanding" is null for contacts who may not see amounts. */
    stats: { active_services: number; open_requests: number; websites: number; outstanding: number | null };
    nextRenewal: { name: string; date: string } | null;
    activity: { id: number; description: string; actor: Person | null; created_at: string; url: string | null }[];
}>();

const { t } = useI18n();
const { account, can } = useAccount();
const { date, fromToday, money } = useFormat();

const figures = computed(() => [
    { label: t('dashboard.openRequests'), value: props.stats.open_requests, href: route('client.requests.index') },
    { label: t('dashboard.activeServices'), value: props.stats.active_services, href: route('client.services.index') },
    { label: t('navigation.websites'), value: props.stats.websites, href: route('client.websites.index') },
    ...(props.stats.outstanding === null
        ? []
        : [
              {
                  label: t('dashboard.outstanding'),
                  value: money(props.stats.outstanding),
                  href: can('can_view_invoices') ? route('client.invoices.index') : undefined,
              },
          ]),
]);
</script>

<template>
    <PageHeader :title="t('dashboard.welcome', { name: account.name })">
        <template v-if="can('can_create_requests')" #actions>
            <Button as-child>
                <Link :href="route('client.requests.create')"><Plus />{{ t('requests.new') }}</Link>
            </Button>
        </template>
    </PageHeader>

    <FigureStrip :figures="figures" />

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <SectionCard :title="t('activity.title')">
            <ActivityList
                :entries="
                    activity.map((entry) => ({ ...entry, text: entry.description, actor: entry.actor?.name ?? null }))
                "
            />
        </SectionCard>
        <SectionCard :title="t('dashboard.nextRenewal')">
            <div class="p-5">
                <template v-if="nextRenewal">
                    <p class="font-medium">{{ nextRenewal.name }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ date(nextRenewal.date) }} ({{ fromToday(nextRenewal.date) }})
                    </p>
                </template>
                <p v-else class="text-sm text-muted-foreground">{{ t('dashboard.noRenewal') }}</p>
            </div>
        </SectionCard>
    </div>
</template>
