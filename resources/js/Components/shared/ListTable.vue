<script setup lang="ts" generic="Row extends { id: number }">
import EmptyState from '@/Components/shared/EmptyState.vue';
import { Table, TableBody, TableHeader, TableRow } from '@/Components/ui/table';

/** Table of a list page: header cells in "head", the cells of one record in the default slot. */
defineProps<{ rows: Row[]; caption: string; empty: string }>();
</script>

<template>
    <div class="overflow-hidden rounded-xl border bg-card">
        <EmptyState v-if="rows.length === 0" :text="empty" />
        <Table v-else>
            <caption class="sr-only">
                {{
                    caption
                }}
            </caption>
            <TableHeader>
                <TableRow class="hover:bg-transparent"><slot name="head" /></TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="row in rows" :key="row.id"><slot :row="row" /></TableRow>
            </TableBody>
        </Table>
    </div>
</template>
