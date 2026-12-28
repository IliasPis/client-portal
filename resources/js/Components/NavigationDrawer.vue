<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Menu } from '@lucide/vue';
import { onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import NavigationList from '@/Components/NavigationList.vue';
import AppBrand from '@/Components/shared/AppBrand.vue';
import { Button } from '@/Components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetTitle, SheetTrigger } from '@/Components/ui/sheet';

/** The navigation on phones and small tablets, for both sides. */
defineOptions({ inheritAttrs: false });

const { t } = useI18n();
const open = ref(false);

onUnmounted(router.on('navigate', () => (open.value = false)));
</script>

<template>
    <Sheet v-model:open="open">
        <SheetTrigger as-child>
            <Button v-bind="$attrs" variant="ghost" size="icon" :aria-label="t('navigation.open')">
                <Menu class="size-5" />
            </Button>
        </SheetTrigger>
        <SheetContent side="left" class="gap-6 border-r-0 bg-rail p-4 text-rail-foreground">
            <SheetTitle class="px-2 pt-1 text-rail-foreground"><AppBrand /></SheetTitle>
            <SheetDescription class="sr-only">{{ t('navigation.label') }}</SheetDescription>
            <NavigationList :aria-label="t('navigation.label')" class="overflow-y-auto" />
        </SheetContent>
    </Sheet>
</template>
