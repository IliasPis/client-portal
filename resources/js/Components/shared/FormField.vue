<script setup lang="ts">
import { computed, useId } from 'vue';
import { Label } from '@/Components/ui/label';

/**
 * Label, hint and error of one input. The slot receives the attributes that
 * connect them, so that a screen reader announces the error with the field:
 *
 *     <FormField v-slot="field" :label="t('…')" :error="form.errors.name" required>
 *         <Input v-bind="field" v-model="form.name" />
 *     </FormField>
 */
const props = defineProps<{ label: string; error?: string; hint?: string; required?: boolean }>();

const id = useId();
const describedBy = computed(
    () => [props.hint && `${id}-hint`, props.error && `${id}-error`].filter(Boolean).join(' ') || undefined,
);
</script>

<template>
    <div class="grid content-start gap-2">
        <Label :for="id">
            <span>{{ label }}<span v-if="required" class="text-destructive" aria-hidden="true"> *</span></span>
        </Label>
        <slot :id="id" :required="required" :aria-invalid="error ? true : undefined" :aria-describedby="describedBy" />
        <p v-if="hint" :id="`${id}-hint`" class="text-xs text-muted-foreground">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="text-sm text-destructive">{{ error }}</p>
    </div>
</template>
