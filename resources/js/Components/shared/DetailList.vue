<script setup lang="ts">
/** Label and value pairs. A value of null is drawn as a dash. */
defineProps<{
    items: { label: string; value: string | number | null | undefined }[];
    /** One pair per line, for narrow columns. */
    stacked?: boolean;
}>();
</script>

<template>
    <dl class="grid gap-x-6 gap-y-4 p-5 text-sm" :class="{ 'sm:grid-cols-2': !stacked }">
        <div v-for="item in items" :key="item.label" class="min-w-0">
            <dt class="text-muted-foreground">{{ item.label }}</dt>
            <dd class="mt-0.5 font-medium break-words whitespace-pre-line">{{ item.value ?? '–' }}</dd>
        </div>
        <slot />
    </dl>
</template>
