<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import ListPagination from '@/Components/shared/ListPagination.vue';
import ListTable from '@/Components/shared/ListTable.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SearchField from '@/Components/shared/SearchField.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import ClientFormDialog from '@/Components/staff/ClientFormDialog.vue';
import SortHead from '@/Components/staff/SortHead.vue';
import { Button } from '@/Components/ui/button';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useAccount } from '@/composables/useAccount';
import { useFilters } from '@/composables/useFilters';
import { useFormat } from '@/composables/useFormat';
import type { EnumValue } from '@/generated/enums';
import type { Paginated } from '@/types';
import type { ClientRecord } from '@/types/staff';

const props = defineProps<{
    clients: Paginated<ClientRecord & { websites_count: number; services_count: number }>;
    filters: {
        search?: string;
        status?: EnumValue<'clientStatus'>;
        priority?: EnumValue<'priority'>;
        sort: string;
        direction: string;
    };
}>();

const { t } = useI18n();
const { can } = useAccount();
const { date } = useFormat();

const filters = useFilters('admin.clients.index', props.filters, ['search', 'status', 'priority', 'sort', 'direction']);
const creating = ref(false);
</script>

<template>
    <PageHeader :title="t('navigation.clients')">
        <template v-if="can('clients.manage')" #actions>
            <Button @click="creating = true"><Plus />{{ t('clients.new') }}</Button>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-3">
        <SearchField v-model="filters.search" :label="t('clients.search')" />
        <EnumSelect
            v-model="filters.status"
            kind="clientStatus"
            :all="t('common.allStatuses')"
            :aria-label="t('fields.status')"
        />
        <EnumSelect
            v-model="filters.priority"
            kind="priority"
            :all="t('common.allPriorities')"
            :aria-label="t('fields.priority')"
        />
    </div>

    <ListTable :rows="clients.data" :caption="t('navigation.clients')" :empty="t('clients.empty')">
        <template #head>
            <SortHead v-model:sort="filters.sort" v-model:direction="filters.direction" column="company_name">
                {{ t('fields.company_name') }}
            </SortHead>
            <SortHead v-model:sort="filters.sort" v-model:direction="filters.direction" column="status">
                {{ t('fields.status') }}
            </SortHead>
            <SortHead
                v-model:sort="filters.sort"
                v-model:direction="filters.direction"
                column="priority"
                class="hidden md:table-cell"
            >
                {{ t('fields.priority') }}
            </SortHead>
            <TableHead class="hidden text-right sm:table-cell">{{ t('navigation.websites') }}</TableHead>
            <TableHead class="hidden text-right sm:table-cell">{{ t('navigation.services') }}</TableHead>
            <SortHead
                v-model:sort="filters.sort"
                v-model:direction="filters.direction"
                column="start_date"
                class="hidden lg:table-cell"
            >
                {{ t('clients.since') }}
            </SortHead>
        </template>

        <template #default="{ row: client }">
            <TableCell>
                <Link :href="route('admin.clients.show', client.id)" class="font-medium hover:underline">{{
                    client.company_name
                }}</Link>
                <p v-if="client.next_action" class="mt-0.5 text-xs text-muted-foreground">{{ client.next_action }}</p>
            </TableCell>
            <TableCell><StatusBadge kind="clientStatus" :value="client.status" /></TableCell>
            <TableCell class="hidden md:table-cell"><StatusBadge kind="priority" :value="client.priority" /></TableCell>
            <TableCell class="hidden text-right sm:table-cell">{{ client.websites_count }}</TableCell>
            <TableCell class="hidden text-right sm:table-cell">{{ client.services_count }}</TableCell>
            <TableCell class="hidden whitespace-nowrap lg:table-cell">{{ date(client.start_date) }}</TableCell>
        </template>
    </ListTable>
    <ListPagination :list="clients" />

    <ClientFormDialog v-if="creating" :client="null" @close="creating = false" />
</template>
