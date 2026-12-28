<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import type { ClientOption, Named } from '@/types';
import type { TaskRecord } from '@/types/staff';

const props = defineProps<{ task: TaskRecord | null; clients: ClientOption[]; assignableUsers: Named[] }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();
const { task, clients } = props;

const form = useForm({
    client_id: task?.client_id ?? (clients.length === 1 ? clients[0].id : null),
    website_id: task?.website_id ?? null,
    title: task?.title ?? '',
    description: task?.description ?? '',
    assigned_to_user_id: task?.assigned_to_user_id ?? null,
    due_date: task?.due_date ?? '',
    priority: task?.priority ?? 'normal',
    status: task?.status ?? 'todo',
    client_visible: task?.client_visible ?? false,
});

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    return task
        ? form.put(route('admin.tasks.update', task.id), options)
        : form.post(route('admin.tasks.store'), options);
}
</script>

<template>
    <FormDialog
        :title="task ? t('tasks.edit') : t('tasks.new')"
        :processing="form.processing"
        @submit="submit"
        @close="emit('close')"
    >
        <FormField v-slot="field" class="sm:col-span-2" :label="t('fields.title')" :error="form.errors.title" required>
            <Input v-bind="field" v-model="form.title" />
        </FormField>
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.description')"
            :error="form.errors.description"
        >
            <Textarea v-bind="field" v-model="form.description" rows="3" />
        </FormField>
        <FormField
            v-if="clients.length !== 1"
            v-slot="field"
            :label="t('fields.client')"
            :error="form.errors.client_id"
        >
            <NativeSelect v-bind="field" v-model="form.client_id" @update:model-value="form.website_id = null">
                <option :value="null">{{ t('tasks.noClient') }}</option>
                <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.company_name }}</option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.assigned_to')" :error="form.errors.assigned_to_user_id">
            <NativeSelect v-bind="field" v-model="form.assigned_to_user_id">
                <option :value="null">{{ t('common.nobody') }}</option>
                <option v-for="user in assignableUsers" :key="user.id" :value="user.id">{{ user.name }}</option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.due_date')" :error="form.errors.due_date">
            <Input v-bind="field" v-model="form.due_date" type="date" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.priority')" :error="form.errors.priority">
            <EnumSelect v-bind="field" v-model="form.priority" kind="priority" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.status')" :error="form.errors.status">
            <EnumSelect v-bind="field" v-model="form.status" kind="taskStatus" />
        </FormField>
        <CheckboxField
            v-if="form.client_id !== null"
            v-model="form.client_visible"
            class="sm:col-span-2"
            :label="t('common.visibleToClient')"
            :error="form.errors.client_visible"
        />
    </FormDialog>
</template>
