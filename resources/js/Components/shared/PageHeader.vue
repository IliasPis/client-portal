<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';

defineProps<{
    title: string;
    text?: string;
    /** The list this record belongs to. */
    back?: { href: string; label: string };
}>();
</script>

<template>
    <Head :title="title" />

    <div class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
        <div class="min-w-0">
            <Link
                v-if="back"
                :href="back.href"
                class="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                {{ back.label }}
            </Link>
            <h1 class="text-2xl font-semibold tracking-tight text-balance break-words sm:text-3xl">{{ title }}</h1>
            <p v-if="text" class="mt-1.5 max-w-prose text-muted-foreground">{{ text }}</p>
            <div v-if="$slots.default" class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                <slot />
            </div>
        </div>
        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
