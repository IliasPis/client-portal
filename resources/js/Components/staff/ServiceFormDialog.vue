<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { useAccount } from '@/composables/useAccount';
import type { ClientOption, WebsiteOption } from '@/types';
import type { ServiceRecord, ServiceType } from '@/types/staff';

const props = defineProps<{
    service: ServiceRecord | null;
    clients: ClientOption[];
    websites: WebsiteOption[];
    serviceTypes: ServiceType[];
}>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();
const { can } = useAccount();
const { service, clients } = props;
const {
    hosting_detail: hosting,
    domain_detail: domain,
    maintenance_detail: maintenance,
    license_detail: license,
} = service ?? {};

const form = useForm({
    client_id: service?.client_id ?? (clients.length === 1 ? clients[0].id : null),
    website_id: service?.website_id ?? null,
    service_type_id: service?.service_type_id ?? null,
    name: service?.name ?? '',
    provider: service?.provider ?? '',
    start_date: service?.start_date ?? '',
    expiration_date: service?.expiration_date ?? '',
    billing_cycle: service?.billing_cycle ?? 'yearly',
    status: service?.status ?? 'active',
    client_price: service?.client_price ?? '',
    internal_cost: service?.internal_cost ?? '',
    auto_renewal: service?.auto_renewal ?? false,
    notes_client: service?.notes_client ?? '',
    notes_internal: service?.notes_internal ?? '',

    hosting_package: hosting?.package ?? '',
    hosting_server: hosting?.server ?? '',
    hosting_ip: hosting?.ip ?? '',
    hosting_storage: hosting?.storage ?? '',
    domain_registrar: domain?.registrar ?? '',
    domain_dns_provider: domain?.dns_provider ?? '',
    domain_nameservers: domain?.nameservers ?? '',
    maintenance_plan: maintenance?.plan ?? '',
    maintenance_sla: maintenance?.sla ?? '',
    maintenance_included_hours: maintenance?.included_hours ?? '',
    maintenance_used_hours: maintenance?.used_hours ?? '',
    license_type: license?.license_type ?? '',
    license_status: license?.license_status ?? '',
    license_purchased_by: license?.purchased_by ?? 'us',
});

/** Extra fields of each category. The server stores only those of the chosen one. */
const details = {
    hosting: ['hosting_package', 'hosting_server', 'hosting_ip', 'hosting_storage'],
    domain: ['domain_registrar', 'domain_dns_provider', 'domain_nameservers'],
    maintenance: ['maintenance_plan', 'maintenance_sla', 'maintenance_included_hours', 'maintenance_used_hours'],
    license: ['license_type', 'license_status'],
    other: [],
} as const;

const category = computed(
    () => props.serviceTypes.find((type) => type.id === form.service_type_id)?.category ?? 'other',
);
const websitesOfClient = computed(() => props.websites.filter((website) => website.client_id === form.client_id));

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    return service
        ? form.put(route('admin.services.update', service.id), options)
        : form.post(route('admin.services.store'), options);
}
</script>

<template>
    <FormDialog
        :title="service ? t('services.edit') : t('services.new')"
        :processing="form.processing"
        wide
        @submit="submit"
        @close="emit('close')"
    >
        <FormField
            v-if="!service && clients.length !== 1"
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.client')"
            :error="form.errors.client_id"
            required
        >
            <NativeSelect v-bind="field" v-model="form.client_id" @update:model-value="form.website_id = null">
                <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.company_name }}</option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.service_type')" :error="form.errors.service_type_id" required>
            <NativeSelect v-bind="field" v-model="form.service_type_id">
                <option v-for="type in serviceTypes" :key="type.id" :value="type.id">{{ type.name }}</option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.website')" :error="form.errors.website_id">
            <NativeSelect v-bind="field" v-model="form.website_id">
                <option :value="null">{{ t('services.noWebsite') }}</option>
                <option v-for="website in websitesOfClient" :key="website.id" :value="website.id">
                    {{ website.domain }}
                </option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.name')" :error="form.errors.name" required>
            <Input v-bind="field" v-model="form.name" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.provider')" :error="form.errors.provider">
            <Input v-bind="field" v-model="form.provider" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.start_date')" :error="form.errors.start_date">
            <Input v-bind="field" v-model="form.start_date" type="date" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.expiration_date')" :error="form.errors.expiration_date">
            <Input v-bind="field" v-model="form.expiration_date" type="date" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.billing_cycle')" :error="form.errors.billing_cycle">
            <EnumSelect v-bind="field" v-model="form.billing_cycle" kind="billingCycle" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.status')" :error="form.errors.status">
            <EnumSelect v-bind="field" v-model="form.status" kind="serviceStatus" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.client_price')" :error="form.errors.client_price">
            <Input v-bind="field" v-model="form.client_price" type="number" min="0" step="0.01" />
        </FormField>
        <FormField
            v-if="can('services.costs')"
            v-slot="field"
            :label="t('fields.internal_cost')"
            :error="form.errors.internal_cost"
        >
            <Input v-bind="field" v-model="form.internal_cost" type="number" min="0" step="0.01" />
        </FormField>
        <CheckboxField v-model="form.auto_renewal" class="sm:col-span-2" :label="t('fields.auto_renewal')" />

        <fieldset v-if="details[category].length > 0" class="grid gap-5 border-t pt-5 sm:col-span-2 sm:grid-cols-2">
            <legend class="float-left mb-1 font-semibold sm:col-span-2">
                {{ t(`enums.serviceCategory.${category}`) }}
            </legend>
            <FormField
                v-for="name in details[category]"
                :key="name"
                v-slot="field"
                :label="t(`fields.${name}`)"
                :error="form.errors[name]"
            >
                <Textarea
                    v-if="name === 'domain_nameservers'"
                    v-bind="field"
                    v-model="form[name]"
                    rows="2"
                    class="min-h-16"
                />
                <Input
                    v-else
                    v-bind="field"
                    v-model="form[name]"
                    :type="name.endsWith('_hours') ? 'number' : 'text'"
                    :min="name.endsWith('_hours') ? 0 : undefined"
                />
            </FormField>
            <FormField
                v-if="category === 'license'"
                v-slot="field"
                :label="t('fields.license_purchased_by')"
                :error="form.errors.license_purchased_by"
            >
                <NativeSelect v-bind="field" v-model="form.license_purchased_by">
                    <option value="us">{{ t('services.purchasedBy.us') }}</option>
                    <option value="client">{{ t('services.purchasedBy.client') }}</option>
                </NativeSelect>
            </FormField>
        </fieldset>

        <FormField
            v-slot="field"
            class="border-t pt-5 sm:col-span-2"
            :label="t('fields.client_visible_notes')"
            :error="form.errors.notes_client"
        >
            <Textarea v-bind="field" v-model="form.notes_client" rows="2" />
        </FormField>
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.internal_notes')"
            :error="form.errors.notes_internal"
        >
            <Textarea v-bind="field" v-model="form.notes_internal" rows="2" />
        </FormField>
    </FormDialog>
</template>
