<script setup lang="ts">
import { Download } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import ListTable from '@/Components/shared/ListTable.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useFormat } from '@/composables/useFormat';
import type { ClientInvoice } from '@/types/client';

defineProps<{ invoices: ClientInvoice[] }>();

const { t } = useI18n();
const { date, money } = useFormat();
</script>

<template>
    <PageHeader :title="t('navigation.invoices')" />

    <ListTable :rows="invoices" :caption="t('navigation.invoices')" :empty="t('invoices.empty')">
        <template #head>
            <TableHead>{{ t('fields.invoice_number') }}</TableHead>
            <TableHead class="hidden sm:table-cell">{{ t('fields.issue_date') }}</TableHead>
            <TableHead class="hidden md:table-cell">{{ t('fields.due_date') }}</TableHead>
            <TableHead class="hidden text-right lg:table-cell">{{ t('fields.subtotal') }}</TableHead>
            <TableHead class="hidden text-right lg:table-cell">{{ t('fields.vat_amount') }}</TableHead>
            <TableHead class="text-right">{{ t('fields.total') }}</TableHead>
            <TableHead>{{ t('fields.status') }}</TableHead>
        </template>

        <template #default="{ row: invoice }">
            <TableCell>
                <span class="font-medium">{{ invoice.invoice_number }}</span>
                <a
                    v-if="invoice.pdf"
                    :href="route('files.download', invoice.pdf.id)"
                    class="mt-0.5 flex items-center gap-1 text-xs text-primary hover:underline"
                >
                    <Download class="size-3" />{{ t('invoices.pdf')
                    }}<span class="sr-only"> {{ invoice.invoice_number }}</span>
                </a>
            </TableCell>
            <TableCell class="hidden whitespace-nowrap sm:table-cell">{{ date(invoice.issue_date) }}</TableCell>
            <TableCell class="hidden whitespace-nowrap md:table-cell">{{ date(invoice.due_date) }}</TableCell>
            <TableCell class="hidden text-right whitespace-nowrap lg:table-cell">{{
                money(invoice.subtotal, invoice.currency)
            }}</TableCell>
            <TableCell class="hidden text-right whitespace-nowrap lg:table-cell">{{
                money(invoice.vat_amount, invoice.currency)
            }}</TableCell>
            <TableCell class="text-right font-medium whitespace-nowrap">{{
                money(invoice.total, invoice.currency)
            }}</TableCell>
            <TableCell><StatusBadge kind="invoiceStatus" :value="invoice.status" /></TableCell>
        </template>
    </ListTable>
</template>
