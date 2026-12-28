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
import ServiceFormDialog from '@/Components/staff/ServiceFormDialog.vue';
import SortHead from '@/Components/staff/SortHead.vue';
import { Button } from '@/Components/ui/button';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useFilters } from '@/composables/useFilters';
import { useFormat } from '@/composables/useFormat';
import type { EnumValue } from '@/generated/enums';
import type { ClientOption, Paginated, WebsiteOption } from '@/types';
import type { ServiceRecord, ServiceType } from '@/types/staff';

const props = defineProps<{
    services: Paginated<ServiceRecord & { client: ClientOption; website: { id: number; domain: string } | null }>;
    filters: {
        search?: string;
        status?: EnumValue<'serviceStatus'>;
        category?: EnumValue<'serviceCategory'>;
        sort: string;
        direction: string;
    };
    clients: ClientOption[];
    websites: WebsiteOption[];
    serviceTypes: ServiceType[];
}>();

const { t } = useI18n();
const { money } = useFormat();

const filters = useFilters('admin.services.index', props.filters, [
    'search',
    'status',
    'category',
    'sort',
    'direction',
]);
const creating = ref(false);
</script>

<template>
    <PageHeader :title="t('navigation.services')">
        <template #actions>
            <Button @click="creating = true"><Plus />{{ t('services.new') }}</Button>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-3">
        <SearchField v-model="filters.search" :label="t('services.search')" />
        <EnumSelect
            v-model="filters.category"
            kind="serviceCategory"
            :all="t('services.allCategories')"
            :aria-label="t('fields.category')"
        />
        <EnumSelect
            v-model="filters.status"
            kind="serviceStatus"
            :all="t('common.allStatuses')"
            :aria-label="t('fields.status')"
        />
    </div>

    <ListTable :rows="services.data" :caption="t('navigation.services')" :empty="t('services.empty')">
        <template #head>
            <SortHead v-model:sort="filters.sort" v-model:direction="filters.direction" column="name">{{
                t('fields.name')
            }}</SortHead>
            <TableHead class="hidden sm:table-cell">{{ t('fields.client') }}</TableHead>
            <SortHead v-model:sort="filters.sort" v-model:direction="filters.direction" column="expiration_date">
                {{ t('fields.expiration_date') }}
            </SortHead>
            <SortHead
                v-model:sort="filters.sort"
                v-model:direction="filters.direction"
                column="client_price"
                class="hidden lg:table-cell"
            >
                {{ t('fields.client_price') }}
            </SortHead>
            <SortHead
                v-model:sort="filters.sort"
                v-model:direction="filters.direction"
                column="status"
                class="hidden md:table-cell"
            >
                {{ t('fields.status') }}
            </SortHead>
        </template>

        <template #default="{ row: service }">
            <TableCell>
                <Link :href="route('admin.services.show', service.id)" class="font-medium hover:underline">{{
                    service.name
                }}</Link>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    {{ service.service_type.name
                    }}<template v-if="service.website"> · {{ service.website.domain }}</template>
                </p>
            </TableCell>
            <TableCell class="hidden sm:table-cell">{{ service.client.company_name }}</TableCell>
            <TableCell><ExpirationDate :date="service.expiration_date" /></TableCell>
            <TableCell class="hidden whitespace-nowrap lg:table-cell">
                {{ money(service.client_price) }}
                <span class="block text-xs text-muted-foreground">{{
                    t(`enums.billingCycle.${service.billing_cycle}`)
                }}</span>
            </TableCell>
            <TableCell class="hidden md:table-cell"
                ><StatusBadge kind="serviceStatus" :value="service.status"
            /></TableCell>
        </template>
    </ListTable>
    <ListPagination :list="services" />

    <ServiceFormDialog
        v-if="creating"
        :service="null"
        :clients="clients"
        :websites="websites"
        :service-types="serviceTypes"
        @close="creating = false"
    />
</template>
