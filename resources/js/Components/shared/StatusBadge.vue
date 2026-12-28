<script lang="ts">
import type { EnumValue } from '@/generated/enums';

type Tone = 'plain' | 'neutral' | 'info' | 'progress' | 'success' | 'warning' | 'danger';

type Kind =
    'clientStatus' | 'invoiceStatus' | 'priority' | 'serviceStatus' | 'taskStatus' | 'ticketStatus' | 'websiteStatus';

/** Complete by type: a status added on the server needs a tone before this compiles. */
const tones: { [K in Kind]: Record<EnumValue<K>, Tone> } = {
    clientStatus: {
        lead: 'info',
        active: 'success',
        inactive: 'neutral',
        suspended: 'warning',
        archived: 'neutral',
    },
    invoiceStatus: {
        draft: 'neutral',
        sent: 'info',
        paid: 'success',
        unpaid: 'warning',
        overdue: 'danger',
        cancelled: 'neutral',
    },
    priority: { low: 'plain', normal: 'plain', high: 'warning', urgent: 'danger' },
    serviceStatus: { active: 'success', pending: 'info', expired: 'danger', cancelled: 'neutral' },
    taskStatus: {
        todo: 'info',
        in_progress: 'progress',
        blocked: 'danger',
        waiting: 'warning',
        completed: 'success',
        cancelled: 'neutral',
    },
    ticketStatus: {
        new: 'info',
        open: 'info',
        in_progress: 'progress',
        waiting_client: 'warning',
        waiting_third_party: 'warning',
        scheduled: 'progress',
        completed: 'success',
        closed: 'neutral',
        cancelled: 'neutral',
    },
    websiteStatus: { active: 'success', inactive: 'neutral', maintenance: 'warning' },
};

const styles: Record<Tone, string> = {
    plain: 'px-0 text-muted-foreground font-normal',
    neutral: 'bg-secondary text-secondary-foreground',
    info: 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200',
    progress: 'bg-violet-100 text-violet-900 dark:bg-violet-950 dark:text-violet-200',
    success: 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    warning: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    danger: 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200',
};
</script>

<script setup lang="ts" generic="K extends Kind">
import { useI18n } from 'vue-i18n';
import { Badge } from '@/Components/ui/badge';

defineProps<{ kind: K; value: EnumValue<K> }>();

const { t } = useI18n();
</script>

<template>
    <Badge :class="styles[tones[kind][value]]" variant="none">{{ t(`enums.${kind}.${value}`) }}</Badge>
</template>
