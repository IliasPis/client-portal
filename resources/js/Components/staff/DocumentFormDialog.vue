<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FileField from '@/Components/shared/FileField.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import type { ClientOption, WebsiteOption } from '@/types';

const props = defineProps<{ clients: ClientOption[]; websites: WebsiteOption[]; clientId: number | null }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();

const form = useForm({
    client_id: props.clientId,
    website_id: null as number | null,
    type: 'contract' as const,
    description: '',
    visible_to_client: false,
    file: [] as File[],
});

const websitesOfClient = computed(() => props.websites.filter((website) => website.client_id === form.client_id));

function submit() {
    form.transform((data) => ({ ...data, file: data.file[0] ?? null })).post(route('admin.documents.store'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <FormDialog
        :title="t('documents.new')"
        :action="t('documents.upload')"
        :processing="form.processing"
        @submit="submit"
        @close="emit('close')"
    >
        <FormField v-slot="field" :label="t('fields.client')" :error="form.errors.client_id" required>
            <NativeSelect v-bind="field" v-model="form.client_id" @update:model-value="form.website_id = null">
                <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.company_name }}</option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.website')" :error="form.errors.website_id">
            <NativeSelect v-bind="field" v-model="form.website_id">
                <option :value="null">{{ t('services.noWebsite') }}</option>
                <option v-for="website in websitesOfClient" :key="website.id" :value="website.id">
                    {{ website.domain }}
                </option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.type')" :error="form.errors.type">
            <EnumSelect v-bind="field" v-model="form.type" kind="documentType" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.description')" :error="form.errors.description">
            <Input v-bind="field" v-model="form.description" />
        </FormField>
        <FileField
            v-model="form.file"
            class="sm:col-span-2"
            name="file"
            :label="t('fields.file')"
            :errors="form.errors"
            required
        />
        <CheckboxField v-model="form.visible_to_client" class="sm:col-span-2" :label="t('common.visibleToClient')" />
    </FormDialog>
</template>
