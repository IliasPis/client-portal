<script setup lang="ts">
defineProps<{ text: string }>();
</script>

<template>
    <div class="flex flex-col items-center gap-3 px-6 py-10 text-center text-sm text-muted-foreground">
        <p class="max-w-prose">{{ text }}</p>
        <slot />
    </div>
</template>
