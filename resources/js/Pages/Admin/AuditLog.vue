<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import ListPagination from '@/Components/shared/ListPagination.vue';
import ListTable from '@/Components/shared/ListTable.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useFormat } from '@/composables/useFormat';
import type { Named, Paginated } from '@/types';

type Values = Record<string, string | number | boolean | null>;

defineProps<{
    entries: Paginated<{
        id: number;
        actor: Named | null;
        action: string;
        entity_label: string;
        previous_value: Values | null;
        new_value: Values | null;
        ip_address: string | null;
        created_at: string;
    }>;
}>();

const { t } = useI18n();
const { dateTime } = useFormat();

/** "client.archived" is stored, "auditLog.actions.client_archived" is its text. */
const nameOf = (action: string) => t(`auditLog.actions.${action.replace('.', '_')}`);

const write = (value: Values[string] | undefined) => (value === null || value === undefined ? '–' : String(value));
</script>

<template>
    <PageHeader :title="t('navigation.auditLog')" :text="t('auditLog.text')" />

    <ListTable :rows="entries.data" :caption="t('navigation.auditLog')" :empty="t('auditLog.empty')">
        <template #head>
            <TableHead>{{ t('auditLog.when') }}</TableHead>
            <TableHead>{{ t('auditLog.what') }}</TableHead>
            <TableHead class="hidden md:table-cell">{{ t('auditLog.changes') }}</TableHead>
            <TableHead class="hidden sm:table-cell">{{ t('auditLog.who') }}</TableHead>
        </template>

        <template #default="{ row: entry }">
            <TableCell class="align-top whitespace-nowrap">{{ dateTime(entry.created_at) }}</TableCell>
            <TableCell class="align-top">
                <span class="font-medium">{{ nameOf(entry.action) }}</span>
                <span class="block text-muted-foreground">{{ entry.entity_label }}</span>
            </TableCell>
            <TableCell class="hidden align-top md:table-cell">
                <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-0.5 font-mono text-xs">
                    <template v-for="name in Object.keys(entry.new_value ?? entry.previous_value ?? {})" :key="name">
                        <dt class="text-muted-foreground">{{ name }}</dt>
                        <dd>
                            <template v-if="entry.previous_value && entry.new_value"
                                >{{ write(entry.previous_value[name]) }} →
                            </template>
                            {{ write((entry.new_value ?? entry.previous_value)?.[name]) }}
                        </dd>
                    </template>
                </dl>
            </TableCell>
            <TableCell class="hidden align-top sm:table-cell">
                {{ entry.actor?.name ?? t('activity.system') }}
                <span v-if="entry.ip_address" class="block text-xs text-muted-foreground">{{ entry.ip_address }}</span>
            </TableCell>
        </template>
    </ListTable>
    <ListPagination :list="entries" />
</template>
