<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import ListPagination from '@/Components/shared/ListPagination.vue';
import ListTable from '@/Components/shared/ListTable.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SearchField from '@/Components/shared/SearchField.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import ViewTabs from '@/Components/shared/ViewTabs.vue';
import { NativeSelect } from '@/Components/ui/native-select';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useFilters } from '@/composables/useFilters';
import { useFormat } from '@/composables/useFormat';
import type { EnumValue } from '@/generated/enums';
import type { ClientOption, Named, Paginated } from '@/types';
import type { TicketCategory, TicketRecord } from '@/types/staff';

const props = defineProps<{
    tickets: Paginated<
        TicketRecord & {
            client: ClientOption;
            website: { id: number; domain: string } | null;
            assigned_to: Named | null;
            category: Named | null;
        }
    >;
    filters: { search?: string; category?: string; priority?: EnumValue<'priority'>; view: string };
    categories: (TicketCategory & { service_type: Named | null })[];
}>();

const { t } = useI18n();
const { date } = useFormat();
const filters = useFilters('admin.tickets.index', props.filters, ['search', 'category', 'priority', 'view']);
</script>

<template>
    <PageHeader :title="t('navigation.requests')" />

    <ViewTabs
        list="requests"
        route-name="admin.tickets.index"
        :views="['open', 'unassigned', 'completed', 'all']"
        :current="filters.view"
    />

    <div class="mb-4 flex flex-wrap gap-3">
        <SearchField v-model="filters.search" :label="t('requests.search')" />
        <NativeSelect v-model="filters.category" class="max-w-72" :aria-label="t('fields.category')">
            <option value="">{{ t('requests.allCategories') }}</option>
            <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                <template v-if="category.service_type">{{ category.service_type.name }}: </template>{{ category.name }}
            </option>
        </NativeSelect>
        <EnumSelect
            v-model="filters.priority"
            kind="priority"
            :all="t('common.allPriorities')"
            :aria-label="t('fields.priority')"
        />
    </div>

    <ListTable :rows="tickets.data" :caption="t('navigation.requests')" :empty="t('requests.empty')">
        <template #head>
            <TableHead>{{ t('fields.title') }}</TableHead>
            <TableHead class="hidden md:table-cell">{{ t('fields.client') }}</TableHead>
            <TableHead class="hidden sm:table-cell">{{ t('fields.priority') }}</TableHead>
            <TableHead>{{ t('fields.status') }}</TableHead>
            <TableHead class="hidden lg:table-cell">{{ t('fields.assigned_to') }}</TableHead>
            <TableHead class="hidden lg:table-cell">{{ t('fields.created_at') }}</TableHead>
        </template>

        <template #default="{ row: ticket }">
            <TableCell>
                <Link :href="route('admin.tickets.show', ticket.id)" class="font-medium hover:underline">{{
                    ticket.title
                }}</Link>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    #{{ ticket.id }}<template v-if="ticket.category"> · {{ ticket.category.name }}</template>
                </p>
            </TableCell>
            <TableCell class="hidden md:table-cell">
                {{ ticket.client.company_name }}
                <span v-if="ticket.website" class="block text-xs text-muted-foreground">{{
                    ticket.website.domain
                }}</span>
            </TableCell>
            <TableCell class="hidden sm:table-cell"><StatusBadge kind="priority" :value="ticket.priority" /></TableCell>
            <TableCell><StatusBadge kind="ticketStatus" :value="ticket.status" /></TableCell>
            <TableCell class="hidden lg:table-cell">{{ ticket.assigned_to?.name ?? t('common.nobody') }}</TableCell>
            <TableCell class="hidden whitespace-nowrap lg:table-cell">{{ date(ticket.created_at) }}</TableCell>
        </template>
    </ListTable>
    <ListPagination :list="tickets" />
</template>
