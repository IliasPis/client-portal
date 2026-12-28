<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { refDebounced } from '@vueuse/core';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxViewport,
} from 'reka-ui';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';

interface Result {
    type: 'client' | 'website' | 'ticket' | 'service' | 'invoice';
    title: string;
    subtitle: string | null;
    url: string;
}

const { t } = useI18n();

const term = ref('');
const settledTerm = refDebounced(term, 250);
const results = ref<Result[]>([]);
const open = ref(false);

watch(settledTerm, async (value) => {
    if (value.trim().length < 2) {
        open.value = false;
        return;
    }

    const response = await fetch(route('admin.search', { q: value }), { headers: { Accept: 'application/json' } });

    // A slow answer to an earlier term must not replace a newer one.
    if (response.ok && value === settledTerm.value) {
        results.value = await response.json();
        open.value = true;
    }
});

function visit(result: Result) {
    term.value = '';
    router.visit(result.url);
}
</script>

<template>
    <ComboboxRoot v-model:open="open" ignore-filter :model-value="null">
        <ComboboxAnchor class="relative block">
            <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <ComboboxInput
                v-model="term"
                type="search"
                :placeholder="t('search.placeholder')"
                :aria-label="t('search.label')"
                class="h-10 w-full rounded-lg border bg-card pr-3 pl-9 text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 md:text-sm"
            />
        </ComboboxAnchor>
        <ComboboxPortal>
            <ComboboxContent
                position="popper"
                align="start"
                :side-offset="6"
                class="z-50 w-(--reka-combobox-trigger-width) min-w-72 rounded-xl border bg-popover p-1 text-sm text-popover-foreground shadow-xl"
            >
                <ComboboxViewport class="max-h-[60vh] overflow-y-auto">
                    <ComboboxEmpty class="px-3 py-6 text-center text-muted-foreground">{{
                        t('search.empty')
                    }}</ComboboxEmpty>
                    <ComboboxItem
                        v-for="result in results"
                        :key="result.url + result.title"
                        :value="result"
                        class="flex cursor-pointer items-center justify-between gap-4 rounded-lg px-3 py-2 data-highlighted:bg-accent data-highlighted:text-accent-foreground"
                        @select.prevent="visit(result)"
                    >
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ result.title }}</span>
                            <span v-if="result.subtitle" class="block truncate text-xs text-muted-foreground">{{
                                result.subtitle
                            }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-muted-foreground">{{
                            t(`search.types.${result.type}`)
                        }}</span>
                    </ComboboxItem>
                </ComboboxViewport>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
