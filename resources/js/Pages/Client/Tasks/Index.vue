<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import EmptyState from '@/Components/shared/EmptyState.vue';
import ListRow from '@/Components/shared/ListRow.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import { useFormat } from '@/composables/useFormat';
import type { ClientTask } from '@/types/client';

const props = defineProps<{ tasks: ClientTask[] }>();

const { t } = useI18n();
const { date } = useFormat();

const about = (task: ClientTask) =>
    [task.description, task.website, task.due_date && t('tasks.due', { date: date(task.due_date) })]
        .filter(Boolean)
        .join(' · ');
</script>

<template>
    <PageHeader :title="t('navigation.tasks')" :text="t('tasks.clientText')" />

    <div class="rounded-xl border bg-card">
        <EmptyState v-if="props.tasks.length === 0" :text="t('tasks.empty')" />
        <ul v-else>
            <ListRow v-for="task in props.tasks" :key="task.id" :title="task.title" :text="about(task)">
                <StatusBadge kind="taskStatus" :value="task.status" />
            </ListRow>
        </ul>
    </div>
</template>
