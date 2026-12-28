<script setup lang="ts">
import { Pencil, Trash2 } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/Components/ui/button';

/** Edit and delete at the end of a table row. The name makes each button distinct when read aloud. */
defineProps<{ item: string; editable?: boolean }>();
defineEmits<{ edit: []; remove: [] }>();

const { t } = useI18n();
</script>

<template>
    <div class="flex justify-end gap-0.5">
        <Button
            v-if="editable"
            variant="ghost"
            size="icon-sm"
            :aria-label="t('common.editItem', { item })"
            @click="$emit('edit')"
        >
            <Pencil />
        </Button>
        <Button
            variant="ghost"
            size="icon-sm"
            class="text-destructive hover:text-destructive"
            :aria-label="t('common.deleteItem', { item })"
            @click="$emit('remove')"
        >
            <Trash2 />
        </Button>
    </div>
</template>
