<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import type { TicketCategory } from '@/types/staff';

const props = defineProps<{ category: TicketCategory | null; serviceTypeId: number }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();

const form = useForm({
    name: props.category?.name ?? '',
    creates_task: props.category?.creates_task ?? true,
    is_active: props.category?.is_active ?? true,
});

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    return props.category
        ? form.put(route('admin.ticketCategories.update', props.category.id), options)
        : form.post(route('admin.ticketCategories.store', props.serviceTypeId), options);
}
</script>

<template>
    <FormDialog
        :title="category ? t('settings.editCategory') : t('settings.newCategory')"
        :processing="form.processing"
        @submit="submit"
        @close="emit('close')"
    >
        <FormField v-slot="field" class="sm:col-span-2" :label="t('fields.name')" :error="form.errors.name" required>
            <Input v-bind="field" v-model="form.name" />
        </FormField>
        <CheckboxField
            v-model="form.creates_task"
            class="sm:col-span-2"
            :label="t('settings.createsTask')"
            :hint="t('settings.createsTaskHint')"
        />
        <CheckboxField
            v-model="form.is_active"
            class="sm:col-span-2"
            :label="t('settings.active')"
            :hint="t('settings.activeHint')"
        />
    </FormDialog>
</template>
