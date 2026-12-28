<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import PriorityBadge from '@/Components/shared/PriorityBadge.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import RowActions from '@/Components/staff/RowActions.vue';
import TaskFormDialog from '@/Components/staff/TaskFormDialog.vue';
import { Badge } from '@/Components/ui/badge';
import { useRemoval } from '@/composables/useConfirm';
import { daysUntil, useFormat } from '@/composables/useFormat';
import type { EnumValue } from '@/generated/enums';
import type { ClientOption, Named } from '@/types';
import type { TaskRecord } from '@/types/staff';

/** Tasks with their status as a select, because that is what changes several times a day. */
defineProps<{
    tasks: (TaskRecord & { client?: ClientOption | null })[];
    clients: ClientOption[];
    assignableUsers: Named[];
    editable: boolean;
}>();

const { t } = useI18n();
const { date } = useFormat();
const remove = useRemoval();
const editing = ref<TaskRecord | null>(null);

const closed: EnumValue<'taskStatus'>[] = ['completed', 'cancelled'];
const isLate = (task: TaskRecord) =>
    task.due_date !== null && !closed.includes(task.status) && daysUntil(task.due_date) < 0;

function setStatus(task: TaskRecord, status: EnumValue<'taskStatus'> | '') {
    const { client_id, website_id, title, description, assigned_to_user_id, priority, due_date, client_visible } = task;

    router.put(
        route('admin.tasks.update', task.id),
        { client_id, website_id, title, description, assigned_to_user_id, priority, due_date, client_visible, status },
        { preserveScroll: true },
    );
}
</script>

<template>
    <EmptyState v-if="tasks.length === 0" :text="t('tasks.empty')" />
    <ul v-else>
        <li
            v-for="task in tasks"
            :key="task.id"
            class="flex flex-wrap items-center gap-x-4 gap-y-3 border-b px-5 py-3.5 text-sm last:border-b-0"
        >
            <div class="min-w-0 flex-1 basis-64">
                <p class="font-medium" :class="{ 'text-muted-foreground line-through': task.status === 'cancelled' }">
                    {{ task.title }}
                </p>
                <p v-if="task.description" class="mt-0.5 line-clamp-2 max-w-prose text-muted-foreground">
                    {{ task.description }}
                </p>
                <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                    <span v-if="task.client">{{ task.client.company_name }}</span>
                    <span v-if="task.assigned_to">{{ task.assigned_to.name }}</span>
                    <span v-if="task.due_date" :class="{ 'font-semibold text-destructive': isLate(task) }">
                        {{ t('tasks.due', { date: date(task.due_date) }) }}
                    </span>
                    <PriorityBadge :priority="task.priority" />
                    <Badge v-if="task.client_visible" variant="outline">{{ t('common.visibleToClient') }}</Badge>
                </p>
            </div>
            <template v-if="editable">
                <EnumSelect
                    class="w-44"
                    kind="taskStatus"
                    :model-value="task.status"
                    :aria-label="t('tasks.statusOf', { task: task.title })"
                    @update:model-value="setStatus(task, $event)"
                />
                <RowActions
                    editable
                    :item="task.title"
                    @edit="editing = task"
                    @remove="remove(route('admin.tasks.destroy', task.id), task.title, task.client_visible)"
                />
            </template>
            <StatusBadge v-else kind="taskStatus" :value="task.status" />
        </li>
    </ul>

    <TaskFormDialog
        v-if="editing"
        :task="editing"
        :clients="clients"
        :assignable-users="assignableUsers"
        @close="editing = null"
    />
</template>
