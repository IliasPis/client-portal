<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import ActivityList from '@/Components/shared/ActivityList.vue';
import EmptyState from '@/Components/shared/EmptyState.vue';
import FigureStrip from '@/Components/shared/FigureStrip.vue';
import ListRow from '@/Components/shared/ListRow.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import PriorityBadge from '@/Components/shared/PriorityBadge.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import { useAccount } from '@/composables/useAccount';
import { useFormat } from '@/composables/useFormat';
import type { ClientOption } from '@/types';
import type { TaskRecord, TicketRecord } from '@/types/staff';

const props = defineProps<{
    stats: Record<
        'active_clients' | 'open_tickets' | 'tasks_due_today' | 'overdue_tasks' | 'upcoming_renewals',
        number
    >;
    openTickets: (TicketRecord & { client: ClientOption })[];
    openTasks: (TaskRecord & { client: ClientOption | null })[];
    activity: {
        id: number;
        description: string;
        client: string;
        actor: string | null;
        created_at: string;
        url: string;
    }[];
}>();

const { t } = useI18n();
const { can } = useAccount();
const { date } = useFormat();

const figures = computed(() => [
    {
        label: t('dashboard.activeClients'),
        value: props.stats.active_clients,
        href: can('clients.view') ? route('admin.clients.index', { status: 'active' }) : undefined,
    },
    {
        label: t('dashboard.openRequests'),
        value: props.stats.open_tickets,
        href: can('tickets.manage') ? route('admin.tickets.index') : undefined,
    },
    {
        label: t('dashboard.tasksDueToday'),
        value: props.stats.tasks_due_today,
        href: can('tasks.manage') ? route('admin.tasks.index') : undefined,
    },
    { label: t('dashboard.overdueTasks'), value: props.stats.overdue_tasks, alert: props.stats.overdue_tasks > 0 },
    {
        label: t('dashboard.upcomingRenewals'),
        value: props.stats.upcoming_renewals,
        href: can('services.manage') ? route('admin.services.index') : undefined,
    },
]);
</script>

<template>
    <PageHeader :title="t('navigation.dashboard')" />

    <FigureStrip :figures="figures" />

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <SectionCard :title="t('dashboard.openRequests')">
            <template v-if="can('tickets.manage')" #action>
                <Link :href="route('admin.tickets.index')" class="text-sm text-primary hover:underline">{{
                    t('common.showAll')
                }}</Link>
            </template>
            <EmptyState v-if="openTickets.length === 0" :text="t('requests.empty')" />
            <ul v-else>
                <ListRow
                    v-for="ticket in openTickets"
                    :key="ticket.id"
                    :title="ticket.title"
                    :text="ticket.client.company_name"
                    :href="can('tickets.manage') ? route('admin.tickets.show', ticket.id) : undefined"
                >
                    <PriorityBadge :priority="ticket.priority" />
                    <StatusBadge kind="ticketStatus" :value="ticket.status" />
                </ListRow>
            </ul>
        </SectionCard>

        <SectionCard :title="t('dashboard.openTasks')">
            <template v-if="can('tasks.manage')" #action>
                <Link :href="route('admin.tasks.index')" class="text-sm text-primary hover:underline">{{
                    t('common.showAll')
                }}</Link>
            </template>
            <EmptyState v-if="openTasks.length === 0" :text="t('tasks.empty')" />
            <ul v-else>
                <ListRow
                    v-for="task in openTasks"
                    :key="task.id"
                    :title="task.title"
                    :text="
                        [task.client?.company_name, task.due_date && date(task.due_date)].filter(Boolean).join(' · ')
                    "
                >
                    <PriorityBadge :priority="task.priority" />
                    <StatusBadge kind="taskStatus" :value="task.status" />
                </ListRow>
            </ul>
        </SectionCard>

        <SectionCard :title="t('activity.title')" class="xl:col-span-2">
            <ActivityList :entries="activity.map((entry) => ({ ...entry, text: entry.description }))" />
        </SectionCard>
    </div>
</template>
