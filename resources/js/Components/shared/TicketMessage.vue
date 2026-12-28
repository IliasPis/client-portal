<script setup lang="ts">
import { Lock, Paperclip } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import { useFormat } from '@/composables/useFormat';
import type { Message } from '@/types/client';

/** One message of a request. "side" is whose page it is, and decides what sits on the right. */
const props = defineProps<{ message: Message; side: 'staff' | 'client' }>();

const { t } = useI18n();
const { dateTime, fileSize } = useFormat();

const internal = computed(() => props.message.type === 'internal_note');
const own = computed(() => (props.message.type === 'client_message') === (props.side === 'client'));
</script>

<template>
    <li class="flex" :class="own ? 'justify-end' : 'justify-start'">
        <article
            class="max-w-[92%] rounded-2xl px-4 py-3 text-sm sm:max-w-[80%]"
            :class="[
                own ? 'rounded-br-sm' : 'rounded-bl-sm',
                internal
                    ? 'border border-dashed border-amber-500 bg-amber-50 text-amber-950 dark:bg-amber-950/50 dark:text-amber-100'
                    : own
                      ? 'bg-accent text-accent-foreground'
                      : 'bg-muted',
            ]"
        >
            <header class="mb-1.5 flex flex-wrap items-baseline gap-x-2 text-xs">
                <span class="font-semibold">{{ message.author?.name ?? t('activity.system') }}</span>
                <span v-if="message.author?.team && side === 'client'">{{ t('requests.team') }}</span>
                <time :datetime="message.created_at" class="opacity-80">{{ dateTime(message.created_at) }}</time>
                <span v-if="internal" class="inline-flex items-center gap-1 font-semibold">
                    <Lock class="size-3 self-center" />{{ t('requests.internalNote') }}
                </span>
            </header>
            <p class="break-words whitespace-pre-line">{{ message.body }}</p>
            <ul v-if="message.files.length > 0" class="mt-3 grid gap-1.5" :aria-label="t('files.attachments')">
                <li v-for="file in message.files" :key="file.id">
                    <a
                        :href="route('files.download', file.id)"
                        class="inline-flex items-center gap-1.5 underline underline-offset-2"
                    >
                        <Paperclip class="size-3.5 shrink-0" />
                        <span class="break-all">{{ file.name }}</span>
                        <span class="shrink-0 text-xs opacity-80">{{ fileSize(file.size) }}</span>
                    </a>
                </li>
            </ul>
        </article>
    </li>
</template>
