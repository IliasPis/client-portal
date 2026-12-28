<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Archive, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import ActivityList from '@/Components/shared/ActivityList.vue';
import DetailList from '@/Components/shared/DetailList.vue';
import EmptyState from '@/Components/shared/EmptyState.vue';
import ExpirationDate from '@/Components/shared/ExpirationDate.vue';
import ListRow from '@/Components/shared/ListRow.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import PriorityBadge from '@/Components/shared/PriorityBadge.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import ClientFormDialog from '@/Components/staff/ClientFormDialog.vue';
import ContactSection from '@/Components/staff/ContactSection.vue';
import NoteSection from '@/Components/staff/NoteSection.vue';
import ReminderFormDialog from '@/Components/staff/ReminderFormDialog.vue';
import ReminderList from '@/Components/staff/ReminderList.vue';
import ServiceFormDialog from '@/Components/staff/ServiceFormDialog.vue';
import TagEditor from '@/Components/staff/TagEditor.vue';
import TaskFormDialog from '@/Components/staff/TaskFormDialog.vue';
import TaskList from '@/Components/staff/TaskList.vue';
import WebsiteFormDialog from '@/Components/staff/WebsiteFormDialog.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs';
import { useAccount } from '@/composables/useAccount';
import { confirm } from '@/composables/useConfirm';
import { useFormat } from '@/composables/useFormat';
import type { Named } from '@/types';
import type {
    ActivityRecord,
    ClientRecord,
    ContactRecord,
    DocumentRecord,
    InvoiceRecord,
    NoteRecord,
    ReminderRecord,
    ServiceRecord,
    ServiceType,
    Tag,
    TaskRecord,
    TicketRecord,
    WebsiteRecord,
} from '@/types/staff';

/** The optional sections arrive only if the person may open their module. */
const props = defineProps<{
    client: ClientRecord & {
        tags: Tag[];
        contacts: ContactRecord[];
        activity_logs: ActivityRecord[];
        websites?: WebsiteRecord[];
        services?: ServiceRecord[];
        tickets?: (TicketRecord & { assigned_to: Named | null })[];
        tasks?: TaskRecord[];
        notes?: NoteRecord[];
        reminders?: ReminderRecord[];
        invoices?: InvoiceRecord[];
        documents?: DocumentRecord[];
    };
    allTags: Tag[];
    serviceTypes: ServiceType[];
    assignableUsers: Named[];
}>();

const { t } = useI18n();
const { can } = useAccount();
const { date, money, fileSize } = useFormat();

const tab = ref('overview');
const dialog = ref<'client' | 'website' | 'service' | 'task' | 'reminder' | null>(null);

const details = computed(() => {
    const { client } = props;

    return [
        { label: t('fields.contact_name'), value: client.contact_name },
        { label: t('fields.phone'), value: client.phone },
        { label: t('fields.email'), value: client.email },
        { label: t('fields.billing_email'), value: client.billing_email },
        { label: t('fields.technical_email'), value: client.technical_email },
        { label: t('fields.address'), value: client.address },
        { label: t('fields.vat_number'), value: client.vat_number },
        { label: t('fields.tax_office'), value: client.tax_office },
        { label: t('fields.start_date'), value: date(client.start_date) },
        { label: t('fields.next_action'), value: client.next_action },
    ];
});

const tabs = computed(() => {
    const { client } = props;

    return [
        { key: 'overview', label: t('clients.overview') },
        { key: 'contacts', label: t('contacts.title'), count: client.contacts.length },
        { key: 'websites', label: t('navigation.websites'), count: client.websites?.length },
        { key: 'services', label: t('navigation.services'), count: client.services?.length },
        { key: 'tickets', label: t('navigation.requests'), count: client.tickets?.length },
        { key: 'tasks', label: t('navigation.tasks'), count: client.tasks?.length },
        { key: 'notes', label: t('navigation.notes'), count: client.notes?.length },
        { key: 'reminders', label: t('navigation.reminders'), count: client.reminders?.length },
        { key: 'invoices', label: t('navigation.invoices'), count: client.invoices?.length },
        { key: 'documents', label: t('navigation.documents'), count: client.documents?.length },
    ].filter(({ key }) => key === 'overview' || client[key as keyof typeof client] !== undefined);
});

async function archive() {
    const answer = await confirm({
        title: t('clients.archiveTitle'),
        text: t('clients.archiveText', { client: props.client.company_name }),
        action: t('clients.archive'),
    });

    if (answer) {
        router.patch(route('admin.clients.archive', props.client.id), {}, { preserveScroll: true });
    }
}

async function remove() {
    const answer = await confirm({
        title: t('clients.removeTitle'),
        text: t('clients.removeText', { client: props.client.company_name }),
        action: t('common.delete'),
    });

    if (answer) {
        router.delete(route('admin.clients.destroy', props.client.id));
    }
}
</script>

<template>
    <PageHeader
        :title="client.company_name"
        :back="{ href: route('admin.clients.index'), label: t('navigation.clients') }"
    >
        <StatusBadge kind="clientStatus" :value="client.status" />
        <PriorityBadge :priority="client.priority" />
        <TagEditor
            :client-id="client.id"
            :tags="client.tags"
            :suggestions="allTags"
            :editable="can('clients.manage')"
        />

        <template v-if="can('clients.manage')" #actions>
            <Button variant="outline" @click="dialog = 'client'"><Pencil />{{ t('common.edit') }}</Button>
            <Button v-if="client.status !== 'archived'" variant="outline" @click="archive"
                ><Archive />{{ t('clients.archive') }}</Button
            >
            <Button variant="destructive" @click="remove"><Trash2 />{{ t('common.delete') }}</Button>
        </template>
    </PageHeader>

    <Tabs v-model="tab">
        <TabsList>
            <TabsTrigger v-for="item in tabs" :key="item.key" :value="item.key">
                {{ item.label }}
                <span v-if="item.count" class="text-xs font-normal text-muted-foreground">{{ item.count }}</span>
            </TabsTrigger>
        </TabsList>

        <TabsContent value="overview" class="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
            <SectionCard :title="t('clients.details')">
                <DetailList :items="details" />
            </SectionCard>
            <SectionCard :title="t('clients.remarks')">
                <DetailList
                    stacked
                    :items="[
                        { label: t('fields.client_visible_notes'), value: client.client_visible_notes },
                        { label: t('fields.internal_notes'), value: client.internal_notes },
                    ]"
                />
            </SectionCard>
            <SectionCard :title="t('activity.title')">
                <ActivityList
                    :entries="
                        client.activity_logs.map((entry) => ({
                            ...entry,
                            text: entry.description,
                            actor: entry.actor?.name ?? null,
                        }))
                    "
                />
            </SectionCard>
        </TabsContent>

        <TabsContent value="contacts">
            <ContactSection :client-id="client.id" :contacts="client.contacts" :editable="can('clients.manage')" />
        </TabsContent>

        <TabsContent v-if="client.websites" value="websites">
            <SectionCard :title="t('navigation.websites')">
                <template #action>
                    <Button size="sm" @click="dialog = 'website'"><Plus />{{ t('websites.new') }}</Button>
                </template>
                <EmptyState v-if="client.websites.length === 0" :text="t('websites.empty')" />
                <ul v-else>
                    <ListRow
                        v-for="website in client.websites"
                        :key="website.id"
                        :title="website.domain"
                        :text="website.name"
                        :href="route('admin.websites.show', website.id)"
                    >
                        <StatusBadge kind="websiteStatus" :value="website.status" />
                    </ListRow>
                </ul>
            </SectionCard>
        </TabsContent>

        <TabsContent v-if="client.services" value="services">
            <SectionCard :title="t('navigation.services')">
                <template #action>
                    <Button size="sm" @click="dialog = 'service'"><Plus />{{ t('services.new') }}</Button>
                </template>
                <EmptyState v-if="client.services.length === 0" :text="t('services.empty')" />
                <ul v-else>
                    <ListRow
                        v-for="service in client.services"
                        :key="service.id"
                        :title="service.name"
                        :text="service.service_type.name"
                        :href="route('admin.services.show', service.id)"
                    >
                        <ExpirationDate :date="service.expiration_date" />
                        <StatusBadge kind="serviceStatus" :value="service.status" />
                    </ListRow>
                </ul>
            </SectionCard>
        </TabsContent>

        <TabsContent v-if="client.tickets" value="tickets">
            <SectionCard :title="t('navigation.requests')">
                <EmptyState v-if="client.tickets.length === 0" :text="t('requests.empty')" />
                <ul v-else>
                    <ListRow
                        v-for="ticket in client.tickets"
                        :key="ticket.id"
                        :title="ticket.title"
                        :text="[date(ticket.created_at), ticket.assigned_to?.name].filter(Boolean).join(' · ')"
                        :href="route('admin.tickets.show', ticket.id)"
                    >
                        <PriorityBadge :priority="ticket.priority" />
                        <StatusBadge kind="ticketStatus" :value="ticket.status" />
                    </ListRow>
                </ul>
            </SectionCard>
        </TabsContent>

        <TabsContent v-if="client.tasks" value="tasks">
            <SectionCard :title="t('navigation.tasks')">
                <template #action>
                    <Button size="sm" @click="dialog = 'task'"><Plus />{{ t('tasks.new') }}</Button>
                </template>
                <TaskList :tasks="client.tasks" :clients="[client]" :assignable-users="assignableUsers" editable />
            </SectionCard>
        </TabsContent>

        <TabsContent v-if="client.notes" value="notes">
            <NoteSection :notes="client.notes" :client-id="client.id" />
        </TabsContent>

        <TabsContent v-if="client.reminders" value="reminders">
            <SectionCard :title="t('navigation.reminders')">
                <template #action>
                    <Button size="sm" @click="dialog = 'reminder'"><Plus />{{ t('reminders.new') }}</Button>
                </template>
                <ReminderList :reminders="client.reminders" editable />
            </SectionCard>
        </TabsContent>

        <TabsContent v-if="client.invoices" value="invoices">
            <SectionCard :title="t('navigation.invoices')">
                <EmptyState v-if="client.invoices.length === 0" :text="t('invoices.empty')" />
                <ul v-else>
                    <ListRow
                        v-for="invoice in client.invoices"
                        :key="invoice.id"
                        :title="invoice.invoice_number"
                        :text="date(invoice.issue_date)"
                    >
                        <span class="font-medium">{{ money(invoice.total, invoice.currency) }}</span>
                        <StatusBadge kind="invoiceStatus" :value="invoice.status" />
                    </ListRow>
                </ul>
            </SectionCard>
        </TabsContent>

        <TabsContent v-if="client.documents" value="documents">
            <SectionCard :title="t('navigation.documents')">
                <EmptyState v-if="client.documents.length === 0" :text="t('documents.empty')" />
                <ul v-else>
                    <ListRow
                        v-for="document in client.documents"
                        :key="document.id"
                        :title="document.description ?? document.file.original_filename"
                        :text="
                            [
                                t(`enums.documentType.${document.type}`),
                                date(document.created_at),
                                fileSize(document.file.size_bytes),
                            ].join(' · ')
                        "
                    >
                        <Badge v-if="document.visible_to_client" variant="outline">{{
                            t('common.visibleToClient')
                        }}</Badge>
                        <a :href="route('files.download', document.file.id)" class="text-primary hover:underline">{{
                            t('files.download')
                        }}</a>
                    </ListRow>
                </ul>
            </SectionCard>
        </TabsContent>
    </Tabs>

    <ClientFormDialog v-if="dialog === 'client'" :client="client" @close="dialog = null" />
    <WebsiteFormDialog v-if="dialog === 'website'" :website="null" :clients="[client]" @close="dialog = null" />
    <ServiceFormDialog
        v-if="dialog === 'service'"
        :service="null"
        :clients="[client]"
        :websites="client.websites ?? []"
        :service-types="serviceTypes"
        @close="dialog = null"
    />
    <TaskFormDialog
        v-if="dialog === 'task'"
        :task="null"
        :clients="[client]"
        :assignable-users="assignableUsers"
        @close="dialog = null"
    />
    <ReminderFormDialog
        v-if="dialog === 'reminder'"
        :clients="[client]"
        :assignable-users="assignableUsers"
        @close="dialog = null"
    />
</template>
