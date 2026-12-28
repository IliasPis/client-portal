<script setup lang="ts" generic="Value">
import { ChevronDown } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

/*
 * The select of the browser: usable with every keyboard, screen reader and
 * phone without a line of script. The options may carry numbers and null.
 */
defineOptions({ inheritAttrs: false });

const props = defineProps<{ class?: HTMLAttributes['class'] }>();
const value = defineModel<Value>();
</script>

<template>
    <div :class="cn('relative min-w-0', props.class)">
        <select
            v-bind="$attrs"
            v-model="value"
            data-slot="native-select"
            class="h-10 w-full min-w-0 appearance-none truncate rounded-lg border border-input bg-card py-2 pr-9 pl-3.5 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 md:text-sm"
        >
            <slot />
        </select>
        <ChevronDown
            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
        />
    </div>
</template>
