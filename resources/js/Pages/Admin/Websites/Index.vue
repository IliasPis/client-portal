<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import ExpirationDate from '@/Components/shared/ExpirationDate.vue';
import ListPagination from '@/Components/shared/ListPagination.vue';
import ListTable from '@/Components/shared/ListTable.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SearchField from '@/Components/shared/SearchField.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import SortHead from '@/Components/staff/SortHead.vue';
import WebsiteFormDialog from '@/Components/staff/WebsiteFormDialog.vue';
import { Button } from '@/Components/ui/button';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useFilters } from '@/composables/useFilters';
import type { EnumValue } from '@/generated/enums';
import type { ClientOption, Paginated } from '@/types';
import type { WebsiteRecord } from '@/types/staff';

const props = defineProps<{
    websites: Paginated<WebsiteRecord & { client: ClientOption; services_count: number }>;
    filters: { search?: string; status?: EnumValue<'websiteStatus'>; sort: string; direction: string };
    clients: ClientOption[];
}>();

const { t } = useI18n();
const filters = useFilters('admin.websites.index', props.filters, ['search', 'status', 'sort', 'direction']);
const creating = ref(false);
</script>

<template>
    <PageHeader :title="t('navigation.websites')">
        <template #actions>
            <Button @click="creating = true"><Plus />{{ t('websites.new') }}</Button>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-3">
        <SearchField v-model="filters.search" :label="t('websites.search')" />
        <EnumSelect
            v-model="filters.status"
            kind="websiteStatus"
            :all="t('common.allStatuses')"
            :aria-label="t('fields.status')"
        />
    </div>

    <ListTable :rows="websites.data" :caption="t('navigation.websites')" :empty="t('websites.empty')">
        <template #head>
            <SortHead v-model:sort="filters.sort" v-model:direction="filters.direction" column="domain">{{
                t('fields.domain')
            }}</SortHead>
            <TableHead class="hidden sm:table-cell">{{ t('fields.client') }}</TableHead>
            <SortHead v-model:sort="filters.sort" v-model:direction="filters.direction" column="status">{{
                t('fields.status')
            }}</SortHead>
            <TableHead class="hidden text-right md:table-cell">{{ t('navigation.services') }}</TableHead>
            <SortHead
                v-model:sort="filters.sort"
                v-model:direction="filters.direction"
                column="ssl_expires_at"
                class="hidden lg:table-cell"
            >
                {{ t('fields.ssl_expires_at') }}
            </SortHead>
        </template>

        <template #default="{ row: website }">
            <TableCell>
                <Link :href="route('admin.websites.show', website.id)" class="font-medium break-all hover:underline">{{
                    website.domain
                }}</Link>
                <p class="mt-0.5 text-xs text-muted-foreground">{{ website.name }}</p>
            </TableCell>
            <TableCell class="hidden sm:table-cell">{{ website.client.company_name }}</TableCell>
            <TableCell><StatusBadge kind="websiteStatus" :value="website.status" /></TableCell>
            <TableCell class="hidden text-right md:table-cell">{{ website.services_count }}</TableCell>
            <TableCell class="hidden lg:table-cell"><ExpirationDate :date="website.ssl_expires_at" /></TableCell>
        </template>
    </ListTable>
    <ListPagination :list="websites" />

    <WebsiteFormDialog v-if="creating" :website="null" :clients="clients" @close="creating = false" />
</template>
