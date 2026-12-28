<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import DetailList from '@/Components/shared/DetailList.vue';
import EmptyState from '@/Components/shared/EmptyState.vue';
import ExpirationDate from '@/Components/shared/ExpirationDate.vue';
import ListRow from '@/Components/shared/ListRow.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import ServiceFormDialog from '@/Components/staff/ServiceFormDialog.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { useAccount } from '@/composables/useAccount';
import { useRemoval } from '@/composables/useConfirm';
import { useFormat } from '@/composables/useFormat';
import type { ClientOption, WebsiteOption } from '@/types';
import type { ServiceRecord, ServiceType, TicketCategory } from '@/types/staff';

const props = defineProps<{
    service: ServiceRecord & {
        client: ClientOption;
        website: { id: number; name: string; domain: string } | null;
        service_type: ServiceType & { ticket_categories: TicketCategory[] };
    };
    websites: WebsiteOption[];
    serviceTypes: ServiceType[];
}>();

const { t } = useI18n();
const { can } = useAccount();
const { date, money } = useFormat();
const remove = useRemoval();

const editing = ref(false);

const terms = computed(() => {
    const { service } = props;

    return [
        { label: t('fields.service_type'), value: service.service_type.name },
        { label: t('fields.provider'), value: service.provider },
        { label: t('fields.start_date'), value: date(service.start_date) },
        { label: t('fields.billing_cycle'), value: t(`enums.billingCycle.${service.billing_cycle}`) },
        { label: t('fields.client_price'), value: money(service.client_price) },
        ...(service.internal_cost === undefined
            ? []
            : [{ label: t('fields.internal_cost'), value: money(service.internal_cost) }]),
        { label: t('fields.auto_renewal'), value: service.auto_renewal ? t('common.yes') : t('common.no') },
    ];
});

const details = computed(() => {
    const {
        hosting_detail: hosting,
        domain_detail: domain,
        maintenance_detail: maintenance,
        license_detail: license,
    } = props.service;

    return [
        ...(hosting
            ? [
                  { label: t('fields.hosting_package'), value: hosting.package },
                  { label: t('fields.hosting_server'), value: hosting.server },
                  { label: t('fields.hosting_ip'), value: hosting.ip },
                  { label: t('fields.hosting_storage'), value: hosting.storage },
              ]
            : []),
        ...(domain
            ? [
                  { label: t('fields.domain_registrar'), value: domain.registrar },
                  { label: t('fields.domain_dns_provider'), value: domain.dns_provider },
                  { label: t('fields.domain_nameservers'), value: domain.nameservers },
              ]
            : []),
        ...(maintenance
            ? [
                  { label: t('fields.maintenance_plan'), value: maintenance.plan },
                  { label: t('fields.maintenance_sla'), value: maintenance.sla },
                  { label: t('fields.maintenance_included_hours'), value: maintenance.included_hours },
                  { label: t('fields.maintenance_used_hours'), value: maintenance.used_hours },
              ]
            : []),
        ...(license
            ? [
                  { label: t('fields.license_type'), value: license.license_type },
                  { label: t('fields.license_status'), value: license.license_status },
                  { label: t('fields.license_purchased_by'), value: t(`services.purchasedBy.${license.purchased_by}`) },
              ]
            : []),
    ];
});
</script>

<template>
    <PageHeader :title="service.name" :back="{ href: route('admin.services.index'), label: t('navigation.services') }">
        <StatusBadge kind="serviceStatus" :value="service.status" />
        <Link
            v-if="can('clients.view')"
            :href="route('admin.clients.show', service.client.id)"
            class="text-primary hover:underline"
        >
            {{ service.client.company_name }}
        </Link>
        <span v-else>{{ service.client.company_name }}</span>
        <span v-if="service.website" class="text-muted-foreground">{{ service.website.domain }}</span>

        <template #actions>
            <Button variant="outline" @click="editing = true"><Pencil />{{ t('common.edit') }}</Button>
            <Button
                variant="destructive"
                @click="remove(route('admin.services.destroy', service.id), service.name, true)"
            >
                <Trash2 />{{ t('common.delete') }}
            </Button>
        </template>
    </PageHeader>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <SectionCard :title="t('services.terms')">
            <DetailList :items="terms">
                <div>
                    <dt class="text-muted-foreground">{{ t('fields.expiration_date') }}</dt>
                    <dd class="mt-0.5 font-medium"><ExpirationDate :date="service.expiration_date" /></dd>
                </div>
            </DetailList>
        </SectionCard>
        <SectionCard v-if="details.length > 0" :title="t(`enums.serviceCategory.${service.service_type.category}`)">
            <DetailList :items="details" />
        </SectionCard>
        <SectionCard :title="t('clients.remarks')">
            <DetailList
                stacked
                :items="[
                    { label: t('fields.client_visible_notes'), value: service.notes_client },
                    { label: t('fields.internal_notes'), value: service.notes_internal },
                ]"
            />
        </SectionCard>
        <SectionCard :title="t('settings.categories')" :text="t('services.categoriesText')">
            <EmptyState v-if="service.service_type.ticket_categories.length === 0" :text="t('settings.noCategories')" />
            <ul v-else>
                <ListRow
                    v-for="category in service.service_type.ticket_categories"
                    :key="category.id"
                    :title="category.name"
                >
                    <Badge v-if="!category.is_active" variant="outline">{{ t('settings.inactive') }}</Badge>
                </ListRow>
            </ul>
        </SectionCard>
    </div>

    <ServiceFormDialog
        v-if="editing"
        :service="service"
        :clients="[service.client]"
        :websites="websites"
        :service-types="serviceTypes"
        @close="editing = false"
    />
</template>
