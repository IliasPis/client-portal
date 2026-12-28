<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ListPagination from '@/Components/shared/ListPagination.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import ViewTabs from '@/Components/shared/ViewTabs.vue';
import ReminderFormDialog from '@/Components/staff/ReminderFormDialog.vue';
import ReminderList from '@/Components/staff/ReminderList.vue';
import { Button } from '@/Components/ui/button';
import type { ClientOption, Named, Paginated } from '@/types';
import type { ReminderRecord } from '@/types/staff';

defineProps<{
    reminders: Paginated<ReminderRecord & { client: ClientOption | null }>;
    view: string;
    clients: ClientOption[];
    assignableUsers: Named[];
}>();

const { t } = useI18n();
const creating = ref(false);
</script>

<template>
    <PageHeader :title="t('navigation.reminders')">
        <template #actions>
            <Button @click="creating = true"><Plus />{{ t('reminders.new') }}</Button>
        </template>
    </PageHeader>

    <ViewTabs
        list="reminders"
        route-name="admin.reminders.index"
        :views="['upcoming', 'completed', 'all']"
        :current="view"
    />
    <div class="rounded-xl border bg-card">
        <ReminderList :reminders="reminders.data" editable />
    </div>
    <ListPagination :list="reminders" />

    <ReminderFormDialog
        v-if="creating"
        :clients="clients"
        :assignable-users="assignableUsers"
        @close="creating = false"
    />
</template>
