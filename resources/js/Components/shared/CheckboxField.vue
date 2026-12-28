<script setup lang="ts">
import { useId } from 'vue';
import { Checkbox } from '@/Components/ui/checkbox';
import { Label } from '@/Components/ui/label';

defineProps<{ label: string; error?: string; hint?: string }>();

const checked = defineModel<boolean>({ required: true });
const id = useId();
</script>

<template>
    <div class="flex items-start gap-2.5">
        <Checkbox
            :id="id"
            v-model="checked"
            :aria-describedby="hint || error ? `${id}-text` : undefined"
            class="mt-0.5"
        />
        <div class="grid gap-1">
            <Label :for="id" class="leading-snug font-normal">{{ label }}</Label>
            <p v-if="hint || error" :id="`${id}-text`" class="text-xs text-muted-foreground">
                {{ hint }}
                <span v-if="error" class="text-sm text-destructive">{{ error }}</span>
            </p>
        </div>
    </div>
</template>
