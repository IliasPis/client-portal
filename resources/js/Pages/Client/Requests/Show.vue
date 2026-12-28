<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import DetailList from '@/Components/shared/DetailList.vue';
import ExternalLink from '@/Components/shared/ExternalLink.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import ReplyForm from '@/Components/shared/ReplyForm.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import TicketMessage from '@/Components/shared/TicketMessage.vue';
import { useAccount } from '@/composables/useAccount';
import { useFormat } from '@/composables/useFormat';
import type { ClientRequest, Message } from '@/types/client';

defineProps<{ ticket: ClientRequest & { service: string | null; messages: Message[] } }>();

const { t } = useI18n();
const { can } = useAccount();
const { dateTime } = useFormat();
</script>

<template>
    <PageHeader :title="ticket.title" :back="{ href: route('client.requests.index'), label: t('navigation.requests') }">
        <span class="text-muted-foreground">#{{ ticket.id }}</span>
        <StatusBadge kind="ticketStatus" :value="ticket.status" />
    </PageHeader>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <SectionCard :title="t('requests.conversation')">
            <ol class="grid gap-4 p-5">
                <TicketMessage v-for="message in ticket.messages" :key="message.id" :message="message" side="client" />
            </ol>
            <ReplyForm
                v-if="can('can_create_requests')"
                class="border-t"
                :url="route('client.requests.messages.store', ticket.id)"
            />
        </SectionCard>
        <SectionCard :title="t('requests.details')">
            <DetailList
                stacked
                :items="[
                    { label: t('fields.website'), value: ticket.website },
                    { label: t('fields.service'), value: ticket.service },
                    { label: t('fields.category'), value: ticket.category },
                    { label: t('fields.priority'), value: t(`enums.priority.${ticket.priority}`) },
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
</template>
