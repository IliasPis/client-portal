<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import PriorityBadge from '@/Components/shared/PriorityBadge.vue';
import ReminderText from '@/Components/shared/ReminderText.vue';
import RowActions from '@/Components/staff/RowActions.vue';
import { Badge } from '@/Components/ui/badge';
import { Checkbox } from '@/Components/ui/checkbox';
import { useRemoval } from '@/composables/useConfirm';
import type { ClientOption } from '@/types';
import type { ReminderRecord } from '@/types/staff';

defineProps<{ reminders: (ReminderRecord & { client?: ClientOption | null })[]; editable: boolean }>();

const { t } = useI18n();
const remove = useRemoval();

function setDone(reminder: ReminderRecord, done: boolean) {
    router.put(
        route('admin.reminders.update', reminder.id),
        { status: done ? 'completed' : 'upcoming' },
        { preserveScroll: true },
    );
}
</script>

<template>
    <EmptyState v-if="reminders.length === 0" :text="t('reminders.empty')" />
    <ul v-else>
        <li
            v-for="reminder in reminders"
            :key="reminder.id"
            class="flex items-start gap-3 border-b px-5 py-3.5 text-sm last:border-b-0"
        >
            <Checkbox
                class="mt-0.5"
                :disabled="!editable"
                :model-value="reminder.status === 'completed'"
                :aria-label="t('reminders.done', { title: reminder.title })"
                @update:model-value="setDone(reminder, $event === true)"
            />
            <ReminderText :reminder="reminder">
                <span v-if="reminder.client">{{ reminder.client.company_name }}</span>
                <span v-if="reminder.assigned_to">{{ reminder.assigned_to.name }}</span>
                <Badge v-if="reminder.owner_type === 'client'" variant="secondary">{{
                    t('reminders.fromClient')
                }}</Badge>
                <PriorityBadge :priority="reminder.priority" />
            </ReminderText>
            <RowActions
                v-if="editable"
                :item="reminder.title"
                @remove="remove(route('admin.reminders.destroy', reminder.id), reminder.title)"
            />
        </li>
    </ul>
</template>
