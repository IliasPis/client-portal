<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useFormat } from '@/composables/useFormat';

const props = defineProps<{
    label: string;
    hint?: string;
    accept?: string;
    multiple?: boolean;
    required?: boolean;
    /** Errors of the whole form; the ones of single files are "name.0" and so on. */
    errors: Partial<Record<string, string>>;
    name: string;
}>();

const files = defineModel<File[]>({ required: true });

const { t } = useI18n();
const { fileSize } = useFormat();
const id = useId();
const input = ref<HTMLInputElement | null>(null);

const messages = computed(() =>
    Object.entries(props.errors)
        .filter(([key]) => key === props.name || key.startsWith(`${props.name}.`))
        .map(([, message]) => message),
);

// The browser keeps its own list, which has to go when the form is reset.
watch(files, (chosen) => {
    if (chosen.length === 0 && input.value) {
        input.value.value = '';
    }
});
</script>

<template>
    <div class="grid gap-2">
        <label :for="id" class="text-sm leading-none font-medium">
            {{ label }}<span v-if="required" class="text-destructive" aria-hidden="true"> *</span>
        </label>
        <input
            :id="id"
            ref="input"
            type="file"
            :accept="accept"
            :multiple="multiple"
            :required="required"
            :aria-invalid="messages.length > 0 || undefined"
            :aria-describedby="`${id}-text`"
            class="block w-full rounded-lg border border-dashed border-input p-2 text-sm text-muted-foreground file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-secondary-foreground focus-visible:outline-2 focus-visible:outline-offset-2 aria-invalid:border-destructive"
            @change="files = Array.from(($event.target as HTMLInputElement).files ?? [])"
        />
        <div :id="`${id}-text`" class="grid gap-1 text-xs text-muted-foreground">
            <p v-if="hint">{{ hint }}</p>
            <ul v-if="multiple && files.length > 0" :aria-label="t('files.chosen')">
                <li v-for="file in files" :key="file.name">{{ file.name }} ({{ fileSize(file.size) }})</li>
            </ul>
            <p v-for="message in messages" :key="message" class="text-sm text-destructive">{{ message }}</p>
        </div>
    </div>
</template>
