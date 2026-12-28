<script setup lang="ts">
import StatusBadge from '@/Components/shared/StatusBadge.vue';
import type { EnumValue } from '@/generated/enums';

/** For lists: draws nothing for a low or normal priority, so that the others stand out. */
defineProps<{ priority: EnumValue<'priority'> }>();
</script>

<template>
    <StatusBadge v-if="priority === 'high' || priority === 'urgent'" kind="priority" :value="priority" />
</template>
