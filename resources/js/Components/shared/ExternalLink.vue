<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';

defineProps<{ href: string }>();

const withoutScheme = (address: string) => address.replace(/^https?:\/\//, '').replace(/\/$/, '');
</script>

<template>
    <a
        :href="href"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 break-all text-primary hover:underline"
    >
        {{ withoutScheme(href) }}
        <ExternalLink class="size-3.5 shrink-0" />
    </a>
</template>
