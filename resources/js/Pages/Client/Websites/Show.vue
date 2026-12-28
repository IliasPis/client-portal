<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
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
import { Button } from '@/Components/ui/button';
import { useAccount } from '@/composables/useAccount';
import type { ClientMaintenanceLog, ClientService, ClientWebsite } from '@/types/client';

defineProps<{
    website: ClientWebsite & {
        open_requests_count: number;
        services: ClientService[];
        maintenance_logs: ClientMaintenanceLog[];
    };
}>();

const { t } = useI18n();
const { can } = useAccount();
</script>

<template>
    <PageHeader
        :title="website.domain"
        :text="website.name"
        :back="{ href: route('client.websites.index'), label: t('navigation.websites') }"
    >
        <StatusBadge kind="websiteStatus" :value="website.status" />
        <Link :href="route('client.requests.index')" class="text-primary hover:underline">
            {{ t('websites.openRequests', website.open_requests_count) }}
        </Link>
        <template v-if="can('can_create_requests')" #actions>
            <Button as-child>
                <Link :href="route('client.requests.create', { website: website.id })"
                    ><Plus />{{ t('requests.new') }}</Link
                >
            </Button>
        </template>
    </PageHeader>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <SectionCard :title="t('maintenance.title')">
            <EmptyState v-if="website.maintenance_logs.length === 0" :text="t('maintenance.empty')" />
            <ul v-else>
                <MaintenanceEntry
                    v-for="log in website.maintenance_logs"
                    :key="log.id"
                    :performed-at="log.performed_at"
                    :minutes="log.duration_minutes"
                    :items="log.items"
                    :notes="log.notes"
                />
            </ul>
        </SectionCard>

        <div class="grid gap-6">
            <SectionCard :title="t('websites.about')">
                <DetailList
                    :items="[
                        { label: t('fields.cms'), value: website.cms },
                        { label: t('fields.hosting_provider'), value: website.hosting_provider },
                        { label: t('fields.ssl_provider'), value: website.ssl_provider },
                    ]"
                >
                    <div>
                        <dt class="text-muted-foreground">{{ t('fields.ssl_expires_at') }}</dt>
                        <dd class="mt-0.5 font-medium"><ExpirationDate :date="website.ssl_expires_at" /></dd>
                    </div>
                    <div v-if="website.production_url">
                        <dt class="text-muted-foreground">{{ t('fields.production_url') }}</dt>
                        <dd class="mt-0.5"><ExternalLink :href="website.production_url" /></dd>
                    </div>
                </DetailList>
                <p v-if="website.notes" class="border-t p-5 text-sm whitespace-pre-line">{{ website.notes }}</p>
            </SectionCard>
            <SectionCard :title="t('navigation.services')">
                <EmptyState v-if="website.services.length === 0" :text="t('services.empty')" />
                <ul v-else>
                    <ListRow
                        v-for="service in website.services"
                        :key="service.id"
                        :title="service.name"
                        :text="service.type"
                    >
                        <ExpirationDate :date="service.expiration_date" />
                    </ListRow>
                </ul>
            </SectionCard>
        </div>
    </div>
</template>
