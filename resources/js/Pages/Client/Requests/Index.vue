<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import ListPagination from '@/Components/shared/ListPagination.vue';
import ListRow from '@/Components/shared/ListRow.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import PriorityBadge from '@/Components/shared/PriorityBadge.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import ViewTabs from '@/Components/shared/ViewTabs.vue';
import { Button } from '@/Components/ui/button';
import { useAccount } from '@/composables/useAccount';
import { useFormat } from '@/composables/useFormat';
import type { Paginated } from '@/types';
import type { ClientRequest } from '@/types/client';

defineProps<{ tickets: Paginated<ClientRequest>; view: string }>();

const { t } = useI18n();
const { can } = useAccount();
const { date } = useFormat();
</script>

<template>
    <PageHeader :title="t('navigation.requests')">
        <template v-if="can('can_create_requests')" #actions>
            <Button as-child>
                <Link :href="route('client.requests.create')"><Plus />{{ t('requests.new') }}</Link>
            </Button>
        </template>
    </PageHeader>

    <ViewTabs
        list="requests"
        route-name="client.requests.index"
        :views="['open', 'waiting', 'completed', 'closed', 'all']"
        :current="view"
    />
    <div class="rounded-xl border bg-card">
        <EmptyState v-if="tickets.data.length === 0" :text="t('requests.empty')" />
        <ul v-else>
            <ListRow
                v-for="ticket in tickets.data"
                :key="ticket.id"
                :title="ticket.title"
                :text="
                    [`#${ticket.id}`, date(ticket.created_at), ticket.website, ticket.category]
                        .filter(Boolean)
                        .join(' · ')
                "
                :href="route('client.requests.show', ticket.id)"
            >
                <PriorityBadge :priority="ticket.priority" />
                <StatusBadge kind="ticketStatus" :value="ticket.status" />
            </ListRow>
        </ul>
    </div>
    <ListPagination :list="tickets" />
</template>
