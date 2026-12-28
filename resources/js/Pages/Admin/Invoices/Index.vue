<script setup lang="ts">
import { Download, Plus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import ListPagination from '@/Components/shared/ListPagination.vue';
import ListTable from '@/Components/shared/ListTable.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SearchField from '@/Components/shared/SearchField.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import InvoiceFormDialog from '@/Components/staff/InvoiceFormDialog.vue';
import RowActions from '@/Components/staff/RowActions.vue';
import { Button } from '@/Components/ui/button';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useRemoval } from '@/composables/useConfirm';
import { useFilters } from '@/composables/useFilters';
import { useFormat } from '@/composables/useFormat';
import type { EnumValue } from '@/generated/enums';
import type { ClientOption, Paginated } from '@/types';
import type { FileRecord, InvoiceRecord } from '@/types/staff';

type InvoiceRow = InvoiceRecord & {
    client: ClientOption;
    website: { id: number; domain: string } | null;
    pdf_file: FileRecord | null;
};

const props = defineProps<{
    invoices: Paginated<InvoiceRow>;
    filters: { search?: string; status?: EnumValue<'invoiceStatus'> };
    clients: ClientOption[];
}>();

const { t } = useI18n();
const { date, money } = useFormat();
const remove = useRemoval();

const filters = useFilters('admin.invoices.index', props.filters, ['search', 'status']);
const dialog = ref<{ invoice: InvoiceRow | null } | null>(null);
</script>

<template>
    <PageHeader :title="t('navigation.invoices')">
        <template #actions>
            <Button @click="dialog = { invoice: null }"><Plus />{{ t('invoices.new') }}</Button>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-3">
        <SearchField v-model="filters.search" :label="t('invoices.search')" />
        <EnumSelect
            v-model="filters.status"
            kind="invoiceStatus"
            :all="t('common.allStatuses')"
            :aria-label="t('fields.status')"
        />
    </div>

    <ListTable :rows="invoices.data" :caption="t('navigation.invoices')" :empty="t('invoices.empty')">
        <template #head>
            <TableHead>{{ t('fields.invoice_number') }}</TableHead>
            <TableHead class="hidden sm:table-cell">{{ t('fields.client') }}</TableHead>
            <TableHead class="hidden lg:table-cell">{{ t('fields.issue_date') }}</TableHead>
            <TableHead class="hidden lg:table-cell">{{ t('fields.due_date') }}</TableHead>
            <TableHead class="text-right">{{ t('fields.total') }}</TableHead>
            <TableHead class="hidden md:table-cell">{{ t('fields.status') }}</TableHead>
            <TableHead
                ><span class="sr-only">{{ t('common.actions') }}</span></TableHead
            >
        </template>

        <template #default="{ row: invoice }">
            <TableCell>
                <span class="font-medium">{{ invoice.invoice_number }}</span>
                <span class="block text-muted-foreground sm:hidden">{{ invoice.client.company_name }}</span>
                <a
                    v-if="invoice.pdf_file"
                    :href="route('files.download', invoice.pdf_file.id)"
                    class="mt-0.5 flex items-center gap-1 text-xs text-primary hover:underline"
                >
                    <Download class="size-3" />{{ t('invoices.pdf')
                    }}<span class="sr-only"> {{ invoice.invoice_number }}</span>
                </a>
            </TableCell>
            <TableCell class="hidden sm:table-cell">{{ invoice.client.company_name }}</TableCell>
            <TableCell class="hidden whitespace-nowrap lg:table-cell">{{ date(invoice.issue_date) }}</TableCell>
            <TableCell class="hidden whitespace-nowrap lg:table-cell">{{ date(invoice.due_date) }}</TableCell>
            <TableCell class="text-right whitespace-nowrap">
                {{ money(invoice.total, invoice.currency) }}
                <StatusBadge kind="invoiceStatus" :value="invoice.status" class="mt-1 ml-auto flex md:hidden" />
            </TableCell>
            <TableCell class="hidden md:table-cell"
                ><StatusBadge kind="invoiceStatus" :value="invoice.status"
            /></TableCell>
            <TableCell>
                <RowActions
                    editable
                    :item="invoice.invoice_number"
                    @edit="dialog = { invoice }"
                    @remove="
                        remove(
                            route('admin.invoices.destroy', invoice.id),
                            invoice.invoice_number,
                            invoice.status !== 'draft',
                        )
                    "
                />
            </TableCell>
        </template>
    </ListTable>
    <ListPagination :list="invoices" />

    <InvoiceFormDialog v-if="dialog" :invoice="dialog.invoice" :clients="clients" @close="dialog = null" />
</template>
