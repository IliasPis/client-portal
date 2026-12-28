<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/Components/ui/badge';
import { daysUntil, useFormat } from '@/composables/useFormat';

const props = defineProps<{ date: string | null }>();

const { t } = useI18n();
const { date: formatDate, fromToday } = useFormat();

/** The time in which the team is reminded of a renewal. */
const NOTICE_DAYS = 30;
const days = computed(() => (props.date ? daysUntil(props.date) : null));
</script>

<template>
    <span v-if="date === null" class="text-muted-foreground">{{ t('common.noExpiry') }}</span>
    <span v-else class="inline-flex flex-wrap items-center gap-x-2 gap-y-1">
        {{ formatDate(date) }}
        <Badge
            v-if="days !== null && days <= NOTICE_DAYS"
            variant="none"
            :class="
                days < 0
                    ? 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200'
                    : 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200'
            "
        >
            {{ fromToday(date) }}
        </Badge>
    </span>
</template>
