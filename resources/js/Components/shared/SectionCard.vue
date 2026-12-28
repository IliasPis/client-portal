<script setup lang="ts">
import { useId } from 'vue';

defineProps<{ title: string; text?: string }>();

const id = useId();
</script>

<template>
    <section :aria-labelledby="id" class="rounded-xl border bg-card text-card-foreground">
        <header class="flex min-h-14 flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b px-5 py-3">
            <div>
                <h2 :id="id" class="font-semibold tracking-tight">{{ title }}</h2>
                <p v-if="text" class="mt-0.5 text-sm text-muted-foreground">{{ text }}</p>
            </div>
            <slot name="action" />
        </header>
        <slot />
    </section>
</template>
