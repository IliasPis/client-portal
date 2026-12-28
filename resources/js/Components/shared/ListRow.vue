<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ title: string; text?: string; href?: string }>();
</script>

<template>
    <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b px-5 py-3 text-sm last:border-b-0">
        <div class="min-w-0 flex-1 basis-48">
            <Link v-if="href" :href="href" class="font-medium break-words hover:underline">{{ title }}</Link>
            <p v-else class="font-medium break-words">{{ title }}</p>
            <p v-if="text" class="mt-0.5 text-muted-foreground">{{ text }}</p>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
    </li>
</template>
