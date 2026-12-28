<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import NavigationDrawer from '@/Components/NavigationDrawer.vue';
import NavigationList from '@/Components/NavigationList.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import UserMenu from '@/Components/UserMenu.vue';
import AppBrand from '@/Components/shared/AppBrand.vue';
import GlobalSearch from '@/Components/staff/GlobalSearch.vue';

const { t } = useI18n();
</script>

<template>
    <div class="min-h-dvh lg:grid lg:grid-cols-[15.5rem_minmax(0,1fr)]">
        <aside
            class="sticky top-0 hidden h-dvh flex-col gap-6 overflow-y-auto bg-rail p-4 text-rail-foreground lg:flex"
        >
            <Link :href="route('admin.dashboard')" class="px-2 pt-1">
                <AppBrand />
            </Link>
            <NavigationList :aria-label="t('navigation.label')" />
        </aside>

        <div class="min-w-0">
            <header
                class="sticky top-0 z-30 flex h-16 items-center gap-2 border-b bg-background/95 px-4 backdrop-blur-sm sm:px-6 lg:px-8"
            >
                <NavigationDrawer class="lg:hidden" />
                <GlobalSearch class="min-w-0 flex-1 sm:max-w-md" />
                <div class="ml-auto flex items-center gap-1">
                    <NotificationBell />
                    <UserMenu />
                </div>
            </header>
            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
