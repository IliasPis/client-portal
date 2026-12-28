<script setup lang="ts">
import { TabsTrigger, type TabsTriggerProps } from 'reka-ui';

const props = defineProps<TabsTriggerProps>();
</script>

<template>
    <TabsTrigger
        v-bind="props"
        data-slot="tabs-trigger"
        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium whitespace-nowrap text-muted-foreground hover:text-foreground data-active:bg-card data-active:text-foreground data-active:shadow-sm"
    >
        <slot />
    </TabsTrigger>
</template>
