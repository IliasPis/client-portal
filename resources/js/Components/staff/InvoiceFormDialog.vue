<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FileField from '@/Components/shared/FileField.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { useFormat } from '@/composables/useFormat';
import type { ClientOption } from '@/types';
import type { FileRecord, InvoiceRecord } from '@/types/staff';

const props = defineProps<{
    invoice: (InvoiceRecord & { pdf_file: FileRecord | null }) | null;
    clients: ClientOption[];
}>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();
const { money } = useFormat();
const { invoice } = props;

const form = useForm({
    client_id: invoice?.client_id ?? null,
    invoice_number: invoice?.invoice_number ?? '',
    issue_date: invoice?.issue_date ?? '',
    due_date: invoice?.due_date ?? '',
    subtotal: invoice?.subtotal ?? '',
    vat_amount: invoice?.vat_amount ?? '',
    status: invoice?.status ?? 'draft',
    pdf: [] as File[],
});

/** Added up in cents, because 0.1 + 0.2 is not 0.3 in floating point. */
const total = computed(
    () => (Math.round(Number(form.subtotal) * 100) + Math.round(Number(form.vat_amount) * 100)) / 100,
);

function submit() {
    form.transform(({ pdf, ...data }) => ({
        ...data,
        total: total.value.toFixed(2),
        ...(pdf[0] && { pdf: pdf[0] }),
        // PHP reads uploaded files only from a POST request.
        ...(invoice && { _method: 'put' }),
    })).post(invoice ? route('admin.invoices.update', invoice.id) : route('admin.invoices.store'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <FormDialog
        :title="invoice ? t('invoices.edit') : t('invoices.new')"
        :text="t('invoices.draftHint')"
        :processing="form.processing"
        @submit="submit"
        @close="emit('close')"
    >
        <FormField
            v-if="!invoice"
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.client')"
            :error="form.errors.client_id"
            required
        >
            <NativeSelect v-bind="field" v-model="form.client_id">
                <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.company_name }}</option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.invoice_number')" :error="form.errors.invoice_number" required>
            <Input v-bind="field" v-model="form.invoice_number" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.status')" :error="form.errors.status">
            <EnumSelect v-bind="field" v-model="form.status" kind="invoiceStatus" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.issue_date')" :error="form.errors.issue_date" required>
            <Input v-bind="field" v-model="form.issue_date" type="date" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.due_date')" :error="form.errors.due_date">
            <Input v-bind="field" v-model="form.due_date" type="date" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.subtotal')" :error="form.errors.subtotal" required>
            <Input v-bind="field" v-model="form.subtotal" type="number" min="0" step="0.01" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.vat_amount')" :error="form.errors.vat_amount" required>
            <Input v-bind="field" v-model="form.vat_amount" type="number" min="0" step="0.01" />
        </FormField>
        <p class="flex items-baseline justify-between rounded-lg bg-muted px-4 py-3 sm:col-span-2" role="status">
            <span>{{ t('fields.total') }}</span>
            <strong class="text-lg">{{ money(total, invoice?.currency) }}</strong>
        </p>
        <FileField
            v-model="form.pdf"
            class="sm:col-span-2"
            name="pdf"
            accept="application/pdf"
            :label="t('fields.pdf')"
            :hint="
                invoice?.pdf_file ? t('invoices.replacesPdf', { file: invoice.pdf_file.original_filename }) : undefined
            "
            :errors="form.errors"
        />
    </FormDialog>
</template>
