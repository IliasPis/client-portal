<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { useId } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import { Badge } from '@/Components/ui/badge';
import { Input } from '@/Components/ui/input';
import type { Tag } from '@/types/staff';

const props = defineProps<{ clientId: number; tags: Tag[]; suggestions: Tag[]; editable: boolean }>();

const { t } = useI18n();
const listId = useId();
const form = useForm({ name: '' });

function add() {
    form.post(route('admin.clients.tags.attach', props.clientId), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function remove(tag: Tag) {
    router.delete(route('admin.clients.tags.detach', [props.clientId, tag.id]), { preserveScroll: true });
}
</script>

<template>
    <ul v-if="tags.length > 0" class="flex flex-wrap gap-1.5" :aria-label="t('clients.tags')">
        <li v-for="tag in tags" :key="tag.id">
            <Badge variant="outline" class="h-6">
                {{ tag.name }}
                <button
                    v-if="editable"
                    type="button"
                    class="-mr-1 rounded-full p-0.5 hover:bg-muted"
                    :aria-label="t('clients.removeTag', { tag: tag.name })"
                    @click="remove(tag)"
                >
                    <X class="size-3" />
                </button>
            </Badge>
        </li>
    </ul>
    <form v-if="editable" @submit.prevent="add">
        <Input
            v-model="form.name"
            class="h-7 w-32 text-xs md:text-xs"
            maxlength="50"
            required
            :list="listId"
            :placeholder="t('clients.addTag')"
            :aria-label="t('clients.addTag')"
        />
        <datalist :id="listId">
            <option v-for="tag in suggestions" :key="tag.id" :value="tag.name" />
        </datalist>
    </form>
</template>
