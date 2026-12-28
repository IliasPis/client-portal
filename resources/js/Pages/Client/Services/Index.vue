<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import ExpirationDate from '@/Components/shared/ExpirationDate.vue';
import ListTable from '@/Components/shared/ListTable.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useAccount } from '@/composables/useAccount';
import { useFormat } from '@/composables/useFormat';
import type { ClientService } from '@/types/client';

defineProps<{ services: ClientService[] }>();

const { t } = useI18n();
const { can } = useAccount();
const { money } = useFormat();
</script>

<template>
    <PageHeader :title="t('navigation.services')" :text="t('services.clientText')" />

    <ListTable :rows="services" :caption="t('navigation.services')" :empty="t('services.empty')">
        <template #head>
            <TableHead>{{ t('fields.name') }}</TableHead>
            <TableHead class="hidden md:table-cell">{{ t('fields.website') }}</TableHead>
            <TableHead>{{ t('fields.expiration_date') }}</TableHead>
            <TableHead v-if="can('can_view_billing')" class="hidden sm:table-cell">{{ t('fields.price') }}</TableHead>
            <TableHead class="hidden sm:table-cell">{{ t('fields.status') }}</TableHead>
        </template>

        <template #default="{ row: service }">
            <TableCell>
                <span class="font-medium">{{ service.name }}</span>
                <span class="block text-xs text-muted-foreground">{{ service.type }}</span>
                <span v-if="service.notes" class="mt-1 block max-w-prose text-muted-foreground">{{
                    service.notes
                }}</span>
            </TableCell>
            <TableCell class="hidden md:table-cell">{{ service.website ?? '–' }}</TableCell>
            <TableCell>
                <ExpirationDate :date="service.expiration_date" />
                <span v-if="service.auto_renewal" class="block text-xs text-muted-foreground">{{
                    t('fields.auto_renewal')
                }}</span>
            </TableCell>
            <TableCell v-if="can('can_view_billing')" class="hidden whitespace-nowrap sm:table-cell">
                {{ money(service.price) }}
                <span class="block text-xs text-muted-foreground">{{
                    t(`enums.billingCycle.${service.billing_cycle}`)
                }}</span>
            </TableCell>
            <TableCell class="hidden sm:table-cell"
                ><StatusBadge kind="serviceStatus" :value="service.status"
            /></TableCell>
        </template>
    </ListTable>
</template>
