<script setup lang="ts">
import { Search } from '@lucide/vue';
import { Input } from '@/Components/ui/input';

defineProps<{ label: string }>();

const term = defineModel<string>({ required: true });
</script>

<template>
    <div class="relative w-full sm:w-80">
        <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
        <Input v-model="term" type="search" :placeholder="label" :aria-label="label" class="pl-9" />
    </div>
</template>
