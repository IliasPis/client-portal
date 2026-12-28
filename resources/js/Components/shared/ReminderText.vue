<script setup lang="ts">
import { computed } from 'vue';
import { daysUntil, useFormat } from '@/composables/useFormat';
import type { ClientReminder } from '@/types/client';

const props = defineProps<{ reminder: Pick<ClientReminder, 'title' | 'description' | 'remind_at' | 'status'> }>();

const { date, fromToday } = useFormat();
const late = computed(() => props.reminder.status === 'upcoming' && daysUntil(props.reminder.remind_at) < 0);
</script>

<template>
    <div class="min-w-0 flex-1">
        <p class="font-medium" :class="{ 'text-muted-foreground line-through': reminder.status !== 'upcoming' }">
            {{ reminder.title }}
        </p>
        <p v-if="reminder.description" class="mt-0.5 max-w-prose whitespace-pre-line text-muted-foreground">
            {{ reminder.description }}
        </p>
        <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
            <span :class="{ 'font-semibold text-destructive': late }">
                {{ date(reminder.remind_at)
                }}<template v-if="reminder.status === 'upcoming'"> ({{ fromToday(reminder.remind_at) }})</template>
            </span>
            <slot />
        </p>
    </div>
</template>
