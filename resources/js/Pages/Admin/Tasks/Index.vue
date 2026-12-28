<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ListPagination from '@/Components/shared/ListPagination.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import ViewTabs from '@/Components/shared/ViewTabs.vue';
import TaskFormDialog from '@/Components/staff/TaskFormDialog.vue';
import TaskList from '@/Components/staff/TaskList.vue';
import { Button } from '@/Components/ui/button';
import type { ClientOption, Named, Paginated } from '@/types';
import type { TaskRecord } from '@/types/staff';

defineProps<{
    tasks: Paginated<TaskRecord & { client: ClientOption | null }>;
    view: string;
    clients: ClientOption[];
    assignableUsers: Named[];
}>();

const { t } = useI18n();
const creating = ref(false);
</script>

<template>
    <PageHeader :title="t('navigation.tasks')">
        <template #actions>
            <Button @click="creating = true"><Plus />{{ t('tasks.new') }}</Button>
        </template>
    </PageHeader>

    <ViewTabs list="tasks" route-name="admin.tasks.index" :views="['open', 'mine', 'all']" :current="view" />
    <div class="rounded-xl border bg-card">
        <TaskList :tasks="tasks.data" :clients="clients" :assignable-users="assignableUsers" editable />
    </div>
    <ListPagination :list="tasks" />

    <TaskFormDialog
        v-if="creating"
        :task="null"
        :clients="clients"
        :assignable-users="assignableUsers"
        @close="creating = false"
    />
</template>
