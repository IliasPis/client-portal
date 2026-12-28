<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import type { ClientOption, Named } from '@/types';

const props = defineProps<{ clients: ClientOption[]; assignableUsers: Named[] }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();

const form = useForm({
    client_id: props.clients.length === 1 ? props.clients[0].id : null,
    title: '',
    description: '',
    remind_at: '',
    priority: 'normal' as const,
    assigned_to_user_id: null,
});

function submit() {
    form.post(route('admin.reminders.store'), { preserveScroll: true, onSuccess: () => emit('close') });
}
</script>

<template>
    <FormDialog
        :title="t('reminders.new')"
        :text="t('reminders.staffOnly')"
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
            <Textarea v-bind="field" v-model="form.description" rows="2" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.remind_at')" :error="form.errors.remind_at" required>
            <Input v-bind="field" v-model="form.remind_at" type="date" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.priority')" :error="form.errors.priority">
            <EnumSelect v-bind="field" v-model="form.priority" kind="priority" />
        </FormField>
        <FormField
            v-if="clients.length !== 1"
            v-slot="field"
            :label="t('fields.client')"
            :error="form.errors.client_id"
        >
            <NativeSelect v-bind="field" v-model="form.client_id">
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
    </FormDialog>
</template>
