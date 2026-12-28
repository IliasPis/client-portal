<script setup lang="ts">
import { appName } from '@/lib/utils';
</script>

<template>
    <span class="flex items-center gap-2.5 font-semibold tracking-tight">
        <img src="/favicon.svg" alt="" class="size-8 rounded-lg ring-1 ring-white/15" />
        <span>{{ appName }}</span>
    </span>
</template>
