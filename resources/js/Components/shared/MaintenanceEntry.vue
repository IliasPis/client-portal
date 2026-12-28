<script setup lang="ts">
import { Check } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { useFormat } from '@/composables/useFormat';
import type { EnumValue } from '@/generated/enums';

/** One maintenance visit with everything that was checked. */
defineProps<{
    performedAt: string;
    minutes: number | null;
    items: EnumValue<'maintenanceCheck'>[];
    notes: string | null;
}>();

const { t } = useI18n();
const { date } = useFormat();
</script>

<template>
    <li class="border-b px-5 py-4 text-sm last:border-b-0">
        <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <span class="font-medium">{{ date(performedAt) }}</span>
            <span v-if="minutes" class="text-muted-foreground">{{ t('maintenance.minutes', { minutes }) }}</span>
            <slot />
        </p>
        <ul class="mt-2 grid gap-x-6 gap-y-1 text-muted-foreground sm:grid-cols-2">
            <li v-for="item in items" :key="item" class="flex items-center gap-1.5">
                <Check class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" />{{
                    t(`enums.maintenanceCheck.${item}`)
                }}
            </li>
        </ul>
        <p v-if="notes" class="mt-2 max-w-prose whitespace-pre-line">{{ notes }}</p>
        <slot name="internal" />
    </li>
</template>
