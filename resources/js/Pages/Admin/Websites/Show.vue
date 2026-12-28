<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ClipboardCheck, Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import DetailList from '@/Components/shared/DetailList.vue';
import EmptyState from '@/Components/shared/EmptyState.vue';
import ExpirationDate from '@/Components/shared/ExpirationDate.vue';
import ExternalLink from '@/Components/shared/ExternalLink.vue';
import ListRow from '@/Components/shared/ListRow.vue';
import MaintenanceEntry from '@/Components/shared/MaintenanceEntry.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import MaintenanceLogDialog from '@/Components/staff/MaintenanceLogDialog.vue';
import NoteSection from '@/Components/staff/NoteSection.vue';
import WebsiteFormDialog from '@/Components/staff/WebsiteFormDialog.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { useAccount } from '@/composables/useAccount';
import { useRemoval } from '@/composables/useConfirm';
import { websiteFields } from '@/lib/websiteFields';
import type { ClientOption } from '@/types';
import type { MaintenanceRecord, NoteRecord, ServiceRecord, WebsiteRecord } from '@/types/staff';

const props = defineProps<{
    website: WebsiteRecord & {
        client: ClientOption;
        services: ServiceRecord[];
        maintenance_logs: MaintenanceRecord[];
        notes: NoteRecord[];
    };
}>();

const { t } = useI18n();
const { can } = useAccount();
const remove = useRemoval();

const dialog = ref<'website' | 'maintenance' | null>(null);

const groups = computed(() =>
    Object.entries(websiteFields).map(([group, names]) => ({
        group,
        items: names.map((name) => ({ label: t(`fields.${name}`), value: props.website[name] })),
    })),
);
</script>

<template>
    <PageHeader
        :title="website.domain"
        :text="website.name"
        :back="{ href: route('admin.websites.index'), label: t('navigation.websites') }"
    >
        <StatusBadge kind="websiteStatus" :value="website.status" />
        <Link
            v-if="can('clients.view')"
            :href="route('admin.clients.show', website.client.id)"
            class="text-primary hover:underline"
        >
            {{ website.client.company_name }}
        </Link>
        <span v-else>{{ website.client.company_name }}</span>

        <template #actions>
            <Button v-if="can('maintenance.manage')" @click="dialog = 'maintenance'"
                ><ClipboardCheck />{{ t('maintenance.new') }}</Button
            >
            <Button variant="outline" @click="dialog = 'website'"><Pencil />{{ t('common.edit') }}</Button>
            <Button
                variant="destructive"
                @click="remove(route('admin.websites.destroy', website.id), website.domain, true)"
            >
                <Trash2 />{{ t('common.delete') }}
            </Button>
        </template>
    </PageHeader>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="grid gap-6">
            <SectionCard :title="t('websites.technical')">
                <DetailList :items="[]">
                    <div v-if="website.production_url">
                        <dt class="text-muted-foreground">{{ t('fields.production_url') }}</dt>
                        <dd class="mt-0.5"><ExternalLink :href="website.production_url" /></dd>
                    </div>
                    <div v-if="website.staging_url">
                        <dt class="text-muted-foreground">{{ t('fields.staging_url') }}</dt>
                        <dd class="mt-0.5"><ExternalLink :href="website.staging_url" /></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">{{ t('fields.ssl_expires_at') }}</dt>
                        <dd class="mt-0.5 font-medium"><ExpirationDate :date="website.ssl_expires_at" /></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">{{ t('fields.cloudflare_enabled') }}</dt>
                        <dd class="mt-0.5 font-medium">
                            {{ website.cloudflare_enabled ? t('common.yes') : t('common.no') }}
                        </dd>
                    </div>
                </DetailList>
                <section v-for="{ group, items } in groups" :key="group" class="border-t">
                    <h3 class="px-5 pt-4 text-sm font-semibold">{{ t(`websites.groups.${group}`) }}</h3>
                    <DetailList :items="items" class="pt-3" />
                </section>
            </SectionCard>

            <SectionCard :title="t('maintenance.title')">
                <EmptyState v-if="website.maintenance_logs.length === 0" :text="t('maintenance.empty')" />
                <ul v-else>
                    <MaintenanceEntry
                        v-for="log in website.maintenance_logs"
                        :key="log.id"
                        :performed-at="log.performed_at"
                        :minutes="log.duration_minutes"
                        :items="log.items.map((item) => item.item_key)"
                        :notes="log.notes_client"
                    >
                        <span v-if="log.performed_by" class="text-muted-foreground">{{ log.performed_by.name }}</span>
                        <Badge v-if="log.client_visible" variant="outline">{{ t('common.visibleToClient') }}</Badge>
                        <template v-if="log.notes_internal" #internal>
                            <p class="mt-2 max-w-prose whitespace-pre-line text-muted-foreground">
                                {{ t('fields.internal_notes') }}: {{ log.notes_internal }}
                            </p>
                        </template>
                    </MaintenanceEntry>
                </ul>
            </SectionCard>
        </div>

        <div class="grid gap-6">
            <SectionCard :title="t('navigation.services')">
                <EmptyState v-if="website.services.length === 0" :text="t('services.empty')" />
                <ul v-else>
                    <ListRow
                        v-for="service in website.services"
                        :key="service.id"
                        :title="service.name"
                        :text="service.service_type.name"
                        :href="can('services.manage') ? route('admin.services.show', service.id) : undefined"
                    >
                        <ExpirationDate :date="service.expiration_date" />
                    </ListRow>
                </ul>
            </SectionCard>
            <SectionCard :title="t('clients.remarks')">
                <DetailList
                    stacked
                    :items="[
                        { label: t('fields.client_visible_notes'), value: website.client_visible_notes },
                        { label: t('fields.internal_notes'), value: website.internal_notes },
                    ]"
                />
            </SectionCard>
            <NoteSection :notes="website.notes" :client-id="website.client.id" :website-id="website.id" />
        </div>
    </div>

    <WebsiteFormDialog
        v-if="dialog === 'website'"
        :website="website"
        :clients="[website.client]"
        @close="dialog = null"
    />
    <MaintenanceLogDialog v-if="dialog === 'maintenance'" :website-id="website.id" @close="dialog = null" />
</template>
