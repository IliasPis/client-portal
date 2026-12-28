<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import NavigationDrawer from '@/Components/NavigationDrawer.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import UserMenu from '@/Components/UserMenu.vue';
import AppBrand from '@/Components/shared/AppBrand.vue';
import { useNavigation } from '@/composables/useNavigation';

const { t } = useI18n();
const navigation = useNavigation();
</script>

<template>
    <div class="min-h-dvh">
        <header class="bg-rail text-rail-foreground">
            <!-- The colours of the dark theme for the buttons, since the header is dark in both. -->
            <div class="dark mx-auto flex h-16 max-w-6xl items-center gap-3 px-4 sm:px-6">
                <NavigationDrawer class="lg:hidden" />
                <Link :href="route('client.dashboard')"><AppBrand /></Link>
                <div class="ml-auto flex items-center gap-1">
                    <NotificationBell />
                    <UserMenu />
                </div>
            </div>
            <nav :aria-label="t('navigation.label')" class="mx-auto hidden max-w-6xl px-4 sm:px-6 lg:block">
                <ul class="-mb-px flex gap-1">
                    <li v-for="item in navigation" :key="item.route">
                        <Link
                            :href="item.href"
                            :aria-current="item.active ? 'page' : undefined"
                            class="block border-b-3 border-transparent px-3 py-2.5 text-sm font-medium text-rail-muted hover:text-rail-foreground aria-[current=page]:border-highlight aria-[current=page]:text-rail-foreground"
                        >
                            {{ t(item.label) }}
                        </Link>
                    </li>
                </ul>
            </nav>
        </header>
        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <slot />
        </main>
    </div>
</template>
