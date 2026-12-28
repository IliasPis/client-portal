<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

/** The figures at the top of a dashboard. The ones with an address lead to their list. */
defineProps<{ figures: { label: string; value: string | number; href?: string; alert?: boolean }[] }>();
</script>

<template>
    <dl
        class="mb-6 grid grid-cols-2 gap-px overflow-hidden rounded-xl border bg-border sm:auto-cols-fr sm:grid-flow-col sm:grid-cols-none"
    >
        <div
            v-for="figure in figures"
            :key="figure.label"
            class="relative flex flex-col justify-between gap-3 bg-card p-4 last:odd:col-span-2 sm:last:odd:col-span-1"
        >
            <dt class="text-sm text-muted-foreground">
                <Link v-if="figure.href" :href="figure.href" class="after:absolute after:inset-0 hover:underline">{{
                    figure.label
                }}</Link>
                <template v-else>{{ figure.label }}</template>
            </dt>
            <dd class="text-2xl font-semibold tracking-tight" :class="{ 'text-destructive': figure.alert }">
                {{ figure.value }}
            </dd>
        </div>
    </dl>
</template>
