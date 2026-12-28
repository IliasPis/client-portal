<script setup lang="ts">
import { TabsList } from 'reka-ui';
</script>

<template>
    <TabsList data-slot="tabs-list" class="flex flex-wrap gap-1 rounded-xl bg-muted p-1">
        <slot />
    </TabsList>
</template>
