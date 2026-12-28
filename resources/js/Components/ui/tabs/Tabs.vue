<script setup lang="ts">
import { TabsRoot } from 'reka-ui';

const tab = defineModel<string>({ required: true });
</script>

<template>
    <TabsRoot v-model="tab" data-slot="tabs" class="grid min-w-0 gap-6">
        <slot />
    </TabsRoot>
</template>
