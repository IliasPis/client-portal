<script setup lang="ts">
import { ArrowDown, ArrowUp } from '@lucide/vue';
import { TableHead } from '@/Components/ui/table';

/** Column header that sorts the list: first ascending, then descending. */
const props = defineProps<{ column: string }>();

const sort = defineModel<string>('sort', { required: true });
const direction = defineModel<string>('direction', { required: true });

function toggle() {
    direction.value = sort.value === props.column && direction.value === 'asc' ? 'desc' : 'asc';
    sort.value = props.column;
}
</script>

<template>
    <TableHead :aria-sort="sort !== column ? undefined : direction === 'asc' ? 'ascending' : 'descending'">
        <button type="button" class="inline-flex items-center gap-1 rounded hover:text-foreground" @click="toggle">
            <slot />
            <component
                :is="direction === 'asc' ? ArrowUp : ArrowDown"
                class="size-3.5"
                :class="{ invisible: sort !== column }"
            />
        </button>
    </TableHead>
</template>
