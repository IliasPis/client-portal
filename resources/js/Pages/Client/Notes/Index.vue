<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import FormField from '@/Components/shared/FormField.vue';
import NoteCard from '@/Components/shared/NoteCard.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Textarea } from '@/Components/ui/textarea';
import type { ClientNote } from '@/types/client';

defineProps<{ notes: ClientNote[] }>();

const { t } = useI18n();
const form = useForm({ body: '' });

function submit() {
    form.post(route('client.notes.store'), { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <PageHeader :title="t('navigation.notes')" :text="t('notes.clientText')" />

    <div class="rounded-xl border bg-card">
        <form class="grid gap-3 border-b p-5" @submit.prevent="submit">
            <FormField v-slot="field" :label="t('notes.new')" :error="form.errors.body">
                <Textarea v-bind="field" v-model="form.body" rows="3" required />
            </FormField>
            <Button type="submit" class="justify-self-end" :disabled="form.processing">{{ t('notes.save') }}</Button>
        </form>
        <EmptyState v-if="notes.length === 0" :text="t('notes.empty')" />
        <ul v-else>
            <NoteCard
                v-for="note in notes"
                :key="note.id"
                :body="note.body"
                :author="note.author?.name ?? null"
                :created-at="note.created_at"
                :website="note.website"
            >
                <Badge v-if="note.author?.team" variant="secondary">{{ t('requests.team') }}</Badge>
            </NoteCard>
        </ul>
    </div>
</template>
