<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import FileField from '@/Components/shared/FileField.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Textarea } from '@/Components/ui/textarea';

const props = defineProps<{ url: string; allowInternal?: boolean }>();

const { t } = useI18n();

const form = useForm<{ body: string; is_internal: boolean; attachments: File[] }>({
    body: '',
    is_internal: false,
    attachments: [],
});

function submit() {
    form.post(props.url, { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <form class="grid gap-4 p-5" @submit.prevent="submit">
        <FormField
            v-slot="field"
            :label="form.is_internal ? t('requests.internalNote') : t('requests.reply')"
            :error="form.errors.body"
        >
            <Textarea
                v-bind="field"
                v-model="form.body"
                rows="4"
                required
                :class="{ 'border-dashed border-amber-500 bg-amber-50 dark:bg-amber-950/40': form.is_internal }"
            />
        </FormField>
        <FileField
            v-model="form.attachments"
            name="attachments"
            :label="t('files.attachments')"
            :errors="form.errors"
            multiple
        />
        <div class="flex flex-wrap items-center justify-between gap-4">
            <CheckboxField v-if="allowInternal" v-model="form.is_internal" :label="t('requests.internalHint')" />
            <Button type="submit" class="ml-auto" :disabled="form.processing">
                {{ form.is_internal ? t('requests.saveNote') : t('requests.send') }}
            </Button>
        </div>
    </form>
</template>
