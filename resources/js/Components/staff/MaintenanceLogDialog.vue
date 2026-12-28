<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { enums, type EnumValue } from '@/generated/enums';

const props = defineProps<{ websiteId: number }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();

const today = new Date();
const form = useForm({
    website_id: props.websiteId,
    performed_at: [today.getFullYear(), today.getMonth() + 1, today.getDate()]
        .map((part) => String(part).padStart(2, '0'))
        .join('-'),
    duration_minutes: '' as number | string,
    items: [] as EnumValue<'maintenanceCheck'>[],
    notes_client: '',
    notes_internal: '',
    client_visible: true,
});

function submit() {
    form.post(route('admin.maintenance-logs.store'), { preserveScroll: true, onSuccess: () => emit('close') });
}
</script>

<template>
    <FormDialog :title="t('maintenance.new')" :processing="form.processing" @submit="submit" @close="emit('close')">
        <FormField v-slot="field" :label="t('fields.performed_at')" :error="form.errors.performed_at" required>
            <Input v-bind="field" v-model="form.performed_at" type="date" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.duration_minutes')" :error="form.errors.duration_minutes">
            <Input v-bind="field" v-model="form.duration_minutes" type="number" min="0" />
        </FormField>
        <fieldset class="sm:col-span-2">
            <legend class="mb-3 text-sm font-medium">{{ t('maintenance.checks') }}</legend>
            <div class="grid gap-2.5 sm:grid-cols-2">
                <label v-for="item in enums.maintenanceCheck" :key="item" class="flex items-center gap-2.5 text-sm">
                    <input v-model="form.items" type="checkbox" :value="item" class="size-4 accent-primary" />
                    {{ t(`enums.maintenanceCheck.${item}`) }}
                </label>
            </div>
            <p v-if="form.errors.items" class="mt-2 text-sm text-destructive">{{ form.errors.items }}</p>
        </fieldset>
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.client_visible_notes')"
            :error="form.errors.notes_client"
        >
            <Textarea v-bind="field" v-model="form.notes_client" rows="2" />
        </FormField>
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.internal_notes')"
            :error="form.errors.notes_internal"
        >
            <Textarea v-bind="field" v-model="form.notes_internal" rows="2" />
        </FormField>
        <CheckboxField v-model="form.client_visible" class="sm:col-span-2" :label="t('common.visibleToClient')" />
    </FormDialog>
</template>
