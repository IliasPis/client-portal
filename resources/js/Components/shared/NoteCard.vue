<script setup lang="ts">
import { useFormat } from '@/composables/useFormat';

defineProps<{ body: string; author: string | null; createdAt: string; website?: string | null }>();

const { dateTime } = useFormat();
</script>

<template>
    <li class="border-b px-5 py-4 text-sm last:border-b-0">
        <p class="max-w-prose break-words whitespace-pre-line">{{ body }}</p>
        <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
            <span v-if="author">{{ author }}</span>
            <time :datetime="createdAt">{{ dateTime(createdAt) }}</time>
            <span v-if="website">{{ website }}</span>
            <slot />
        </p>
    </li>
</template>
