<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { websiteFields, type WebsiteField } from '@/lib/websiteFields';
import type { ClientOption } from '@/types';
import type { WebsiteRecord } from '@/types/staff';

/** With one client the choice is made, and the form does not ask for it. */
const props = defineProps<{ website: WebsiteRecord | null; clients: ClientOption[] }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();
const { website, clients } = props;

const technical = Object.fromEntries(
    Object.values(websiteFields)
        .flat()
        .map((name) => [name, website?.[name] ?? '']),
) as Record<WebsiteField, string>;

const form = useForm({
    client_id: website?.client_id ?? (clients.length === 1 ? clients[0].id : null),
    name: website?.name ?? '',
    domain: website?.domain ?? '',
    status: website?.status ?? 'active',
    production_url: website?.production_url ?? '',
    staging_url: website?.staging_url ?? '',
    ...technical,
    ssl_expires_at: website?.ssl_expires_at ?? '',
    cloudflare_enabled: website?.cloudflare_enabled ?? false,
    client_visible_notes: website?.client_visible_notes ?? '',
    internal_notes: website?.internal_notes ?? '',
});

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    return website
        ? form.put(route('admin.websites.update', website.id), options)
        : form.post(route('admin.websites.store'), options);
}
</script>

<template>
    <FormDialog
        :title="website ? t('websites.edit') : t('websites.new')"
        :processing="form.processing"
        wide
        @submit="submit"
        @close="emit('close')"
    >
        <FormField
            v-if="!website && clients.length !== 1"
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
        <FormField v-slot="field" :label="t('fields.name')" :error="form.errors.name" required>
            <Input v-bind="field" v-model="form.name" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.domain')" :error="form.errors.domain" required>
            <Input v-bind="field" v-model="form.domain" placeholder="example.com" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.production_url')" :error="form.errors.production_url">
            <Input v-bind="field" v-model="form.production_url" type="url" placeholder="https://" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.staging_url')" :error="form.errors.staging_url">
            <Input v-bind="field" v-model="form.staging_url" type="url" placeholder="https://" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.status')" :error="form.errors.status">
            <EnumSelect v-bind="field" v-model="form.status" kind="websiteStatus" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.ssl_expires_at')" :error="form.errors.ssl_expires_at">
            <Input v-bind="field" v-model="form.ssl_expires_at" type="date" />
        </FormField>

        <fieldset
            v-for="(names, group) in websiteFields"
            :key="group"
            class="grid gap-5 border-t pt-5 sm:col-span-2 sm:grid-cols-2"
        >
            <legend class="float-left mb-1 font-semibold sm:col-span-2">{{ t(`websites.groups.${group}`) }}</legend>
            <FormField
                v-for="name in names"
                :key="name"
                v-slot="field"
                :label="t(`fields.${name}`)"
                :error="form.errors[name]"
            >
                <Input v-bind="field" v-model="form[name]" />
            </FormField>
            <CheckboxField
                v-if="group === 'delivery'"
                v-model="form.cloudflare_enabled"
                class="sm:mt-9"
                :label="t('fields.cloudflare_enabled')"
            />
        </fieldset>

        <FormField
            v-slot="field"
            class="border-t pt-5 sm:col-span-2"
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
