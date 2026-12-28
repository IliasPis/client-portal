<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useNavigation } from '@/composables/useNavigation';

const { t } = useI18n();
const navigation = useNavigation();
</script>

<template>
    <nav>
        <ul class="grid gap-0.5">
            <li v-for="item in navigation" :key="item.route">
                <Link
                    :href="item.href"
                    :aria-current="item.active ? 'page' : undefined"
                    class="relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-rail-muted hover:bg-white/5 hover:text-rail-foreground aria-[current=page]:bg-white/10 aria-[current=page]:text-rail-foreground aria-[current=page]:before:absolute aria-[current=page]:before:inset-y-2 aria-[current=page]:before:left-0 aria-[current=page]:before:w-1 aria-[current=page]:before:rounded-full aria-[current=page]:before:bg-highlight"
                >
                    <component :is="item.icon" class="size-4.5 shrink-0" />
                    {{ t(item.label) }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
