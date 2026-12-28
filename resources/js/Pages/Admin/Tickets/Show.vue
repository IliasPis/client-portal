<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import DetailList from '@/Components/shared/DetailList.vue';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import ExternalLink from '@/Components/shared/ExternalLink.vue';
import FormField from '@/Components/shared/FormField.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import ReplyForm from '@/Components/shared/ReplyForm.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import TicketMessage from '@/Components/shared/TicketMessage.vue';
import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { useAccount } from '@/composables/useAccount';
import { useRemoval } from '@/composables/useConfirm';
import { useFormat } from '@/composables/useFormat';
import type { EnumValue } from '@/generated/enums';
import type { ClientOption, Named } from '@/types';
import type { Message } from '@/types/client';
import type { FileRecord, TicketRecord } from '@/types/staff';

const props = defineProps<{
    ticket: TicketRecord & {
        url: string | null;
        client: ClientOption;
        website: { id: number; name: string; domain: string } | null;
        service: Named | null;
        category: Named | null;
        created_by: Named | null;
        assigned_to: Named | null;
        messages: {
            id: number;
            body: string;
            message_type: EnumValue<'ticketMessageType'>;
            author: Named | null;
            attachments: { id: number; file: FileRecord }[];
            created_at: string;
        }[];
    };
    assignableUsers: Named[];
}>();

const { t } = useI18n();
const { can } = useAccount();
const { dateTime } = useFormat();
const remove = useRemoval();

const messages = computed<Message[]>(() =>
    props.ticket.messages.map((message) => ({
        id: message.id,
        body: message.body,
        type: message.message_type,
        author: message.author && { name: message.author.name, team: message.message_type !== 'client_message' },
        files: message.attachments.map(({ file }) => ({
            id: file.id,
            name: file.original_filename,
            size: file.size_bytes,
        })),
        created_at: message.created_at,
    })),
);

const form = useForm({
    status: props.ticket.status,
    priority: props.ticket.priority,
    assigned_to_user_id: props.ticket.assigned_to?.id ?? null,
});

function save() {
    // What was saved becomes the state "isDirty" compares with.
    form.put(route('admin.tickets.update', props.ticket.id), {
        preserveScroll: true,
        onSuccess: () => form.defaults(),
    });
}
</script>

<template>
    <PageHeader :title="ticket.title" :back="{ href: route('admin.tickets.index'), label: t('navigation.requests') }">
        <span class="text-muted-foreground">#{{ ticket.id }}</span>
        <StatusBadge kind="ticketStatus" :value="ticket.status" />
        <Link
            v-if="can('clients.view')"
            :href="route('admin.clients.show', ticket.client.id)"
            class="text-primary hover:underline"
        >
            {{ ticket.client.company_name }}
        </Link>
        <span v-else>{{ ticket.client.company_name }}</span>

        <template #actions>
            <Button
                variant="destructive"
                @click="remove(route('admin.tickets.destroy', ticket.id), ticket.title, true)"
            >
                <Trash2 />{{ t('common.delete') }}
            </Button>
        </template>
    </PageHeader>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <SectionCard :title="t('requests.conversation')">
            <ol class="grid gap-4 p-5">
                <TicketMessage v-for="message in messages" :key="message.id" :message="message" side="staff" />
            </ol>
            <ReplyForm
                class="border-t"
                :url="route('admin.tickets.messages.store', ticket.id)"
                :allow-internal="can('tickets.internal')"
            />
        </SectionCard>

        <div class="grid gap-6">
            <SectionCard :title="t('requests.handling')">
                <form class="grid gap-4 p-5" @submit.prevent="save">
                    <FormField v-slot="field" :label="t('fields.status')" :error="form.errors.status">
                        <EnumSelect v-bind="field" v-model="form.status" kind="ticketStatus" />
                    </FormField>
                    <FormField v-slot="field" :label="t('fields.priority')" :error="form.errors.priority">
                        <EnumSelect v-bind="field" v-model="form.priority" kind="priority" />
                    </FormField>
                    <FormField v-slot="field" :label="t('fields.assigned_to')" :error="form.errors.assigned_to_user_id">
                        <NativeSelect v-bind="field" v-model="form.assigned_to_user_id">
                            <option :value="null">{{ t('common.nobody') }}</option>
                            <option v-for="user in assignableUsers" :key="user.id" :value="user.id">
                                {{ user.name }}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <Button type="submit" :disabled="form.processing || !form.isDirty">{{ t('common.save') }}</Button>
                </form>
            </SectionCard>
            <SectionCard :title="t('clients.details')">
                <DetailList
                    stacked
                    :items="[
                        { label: t('fields.website'), value: ticket.website?.domain },
                        { label: t('fields.service'), value: ticket.service?.name },
                        { label: t('fields.category'), value: ticket.category?.name },
                        { label: t('fields.created_by'), value: ticket.created_by?.name },
                        { label: t('fields.created_at'), value: dateTime(ticket.created_at) },
                    ]"
                >
                    <div v-if="ticket.url">
                        <dt class="text-muted-foreground">{{ t('fields.url') }}</dt>
                        <dd class="mt-0.5"><ExternalLink :href="ticket.url" /></dd>
                    </div>
                </DetailList>
            </SectionCard>
        </div>
    </div>
</template>
