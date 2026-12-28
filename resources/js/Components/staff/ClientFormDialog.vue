<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import type { ClientRecord } from '@/types/staff';

const props = defineProps<{ client: ClientRecord | null }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();
const { client } = props;

const form = useForm({
    company_name: client?.company_name ?? '',
    contact_name: client?.contact_name ?? '',
    vat_number: client?.vat_number ?? '',
    tax_office: client?.tax_office ?? '',
    email: client?.email ?? '',
    phone: client?.phone ?? '',
    billing_email: client?.billing_email ?? '',
    technical_email: client?.technical_email ?? '',
    address: client?.address ?? '',
    status: client?.status ?? 'active',
    priority: client?.priority ?? 'normal',
    start_date: client?.start_date ?? '',
    next_action: client?.next_action ?? '',
    client_visible_notes: client?.client_visible_notes ?? '',
    internal_notes: client?.internal_notes ?? '',
});

const textFields = ['contact_name', 'vat_number', 'tax_office', 'phone', 'address'] as const;
const emailFields = ['email', 'billing_email', 'technical_email'] as const;

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    return client
        ? form.put(route('admin.clients.update', client.id), options)
        : form.post(route('admin.clients.store'), options);
}
</script>

<template>
    <FormDialog
        :title="client ? t('clients.edit') : t('clients.new')"
        :processing="form.processing"
        wide
        @submit="submit"
        @close="emit('close')"
    >
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.company_name')"
            :error="form.errors.company_name"
            required
        >
            <Input v-bind="field" v-model="form.company_name" />
        </FormField>
        <FormField
            v-for="name in textFields"
            :key="name"
            v-slot="field"
            :label="t(`fields.${name}`)"
            :error="form.errors[name]"
        >
            <Input v-bind="field" v-model="form[name]" />
        </FormField>
        <FormField
            v-for="name in emailFields"
            :key="name"
            v-slot="field"
            :label="t(`fields.${name}`)"
            :error="form.errors[name]"
        >
            <Input v-bind="field" v-model="form[name]" type="email" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.status')" :error="form.errors.status">
            <EnumSelect v-bind="field" v-model="form.status" kind="clientStatus" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.priority')" :error="form.errors.priority">
            <EnumSelect v-bind="field" v-model="form.priority" kind="priority" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.start_date')" :error="form.errors.start_date">
            <Input v-bind="field" v-model="form.start_date" type="date" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.next_action')" :error="form.errors.next_action">
            <Input v-bind="field" v-model="form.next_action" />
        </FormField>
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.client_visible_notes')"
            :error="form.errors.client_visible_notes"
        >
            <Textarea v-bind="field" v-model="form.client_visible_notes" rows="2" />
        </FormField>
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.internal_notes')"
            :error="form.errors.internal_notes"
        >
            <Textarea v-bind="field" v-model="form.internal_notes" rows="2" />
        </FormField>
    </FormDialog>
</template>
