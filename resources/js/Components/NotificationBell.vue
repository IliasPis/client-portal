<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import { Button } from '@/Components/ui/button';
import { useFormat } from '@/composables/useFormat';

interface NotificationItem {
    id: string;
    title: string;
    body: string | null;
    url: string | null;
    read: boolean;
    created_at: string;
}

const { t } = useI18n();
const { dateTime } = useFormat();
const page = usePage();

const open = ref(false);
const items = ref<NotificationItem[] | null>(null);

// The number comes with every page, the texts only when somebody looks.
async function load(opened: boolean) {
    if (opened) {
        const response = await fetch(route('notifications.index'), { headers: { Accept: 'application/json' } });
        items.value = response.ok ? await response.json() : [];
    }
}

function read(item: NotificationItem) {
    open.value = false;
    router.post(
        route('notifications.read', item.id),
        {},
        { preserveScroll: true, preserveState: true, onSuccess: () => item.url && router.visit(item.url) },
    );
}

function readAll() {
    open.value = false;
    router.post(route('notifications.readAll'), {}, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <PopoverRoot v-model:open="open" @update:open="load">
        <PopoverTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative"
                :aria-label="t('notifications.open', page.props.unreadNotifications)"
            >
                <Bell class="size-5" />
                <span
                    v-if="page.props.unreadNotifications > 0"
                    class="absolute top-1 right-1 grid h-4 min-w-4 place-items-center rounded-full bg-highlight px-1 text-[0.6875rem] font-bold text-black"
                >
                    {{ page.props.unreadNotifications > 9 ? '9+' : page.props.unreadNotifications }}
                </span>
            </Button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                align="end"
                :side-offset="6"
                :collision-padding="12"
                :aria-label="t('notifications.title')"
                class="z-50 w-96 max-w-[calc(100vw-1.5rem)] rounded-xl border bg-popover text-sm text-popover-foreground shadow-xl outline-none"
            >
                <div class="flex items-center justify-between gap-4 border-b px-4 py-3">
                    <h2 class="font-semibold">{{ t('notifications.title') }}</h2>
                    <button
                        v-if="page.props.unreadNotifications > 0"
                        type="button"
                        class="text-primary hover:underline"
                        @click="readAll"
                    >
                        {{ t('notifications.readAll') }}
                    </button>
                </div>
                <p v-if="items === null" class="px-4 py-8 text-center text-muted-foreground">
                    {{ t('common.loading') }}
                </p>
                <EmptyState v-else-if="items.length === 0" :text="t('notifications.empty')" />
                <ul v-else class="max-h-[60vh] overflow-y-auto">
                    <li v-for="item in items" :key="item.id" class="border-b last:border-b-0">
                        <button
                            type="button"
                            class="flex w-full gap-3 px-4 py-3 text-left hover:bg-muted"
                            @click="read(item)"
                        >
                            <span
                                class="mt-1.5 size-2 shrink-0 rounded-full"
                                :class="item.read ? 'bg-transparent' : 'bg-primary'"
                            >
                                <span v-if="!item.read" class="sr-only">{{ t('notifications.unread') }}</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block font-medium">{{ item.title }}</span>
                                <span v-if="item.body" class="mt-0.5 line-clamp-2 block text-muted-foreground">{{
                                    item.body
                                }}</span>
                                <span class="mt-1 block text-xs text-muted-foreground">{{
                                    dateTime(item.created_at)
                                }}</span>
                            </span>
                        </button>
                    </li>
                </ul>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
