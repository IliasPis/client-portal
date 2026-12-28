<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import EmptyState from '@/Components/shared/EmptyState.vue';
import FormField from '@/Components/shared/FormField.vue';
import NoteCard from '@/Components/shared/NoteCard.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Textarea } from '@/Components/ui/textarea';
import { useAccount } from '@/composables/useAccount';
import type { NoteRecord } from '@/types/staff';

/** Notes of the team and of the client about a client or one of its websites. */
const props = defineProps<{ notes: NoteRecord[]; clientId: number; websiteId?: number }>();

const { t } = useI18n();
const { can } = useAccount();

const form = useForm({ body: '', shared: false });

function submit() {
    form.transform(({ body, shared }) => ({
        body,
        visibility: shared ? 'shared' : 'internal',
        client_id: props.clientId,
        website_id: props.websiteId ?? null,
    })).post(route('admin.notes.store'), { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <SectionCard :title="t('navigation.notes')">
        <form v-if="can('notes.manage')" class="grid gap-3 border-b p-5" @submit.prevent="submit">
            <FormField v-slot="field" :label="t('notes.new')" :error="form.errors.body">
                <Textarea v-bind="field" v-model="form.body" rows="2" required />
            </FormField>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <CheckboxField v-model="form.shared" :label="t('common.visibleToClient')" />
                <Button type="submit" size="sm" :disabled="form.processing">{{ t('notes.save') }}</Button>
            </div>
        </form>
        <EmptyState v-if="notes.length === 0" :text="t('notes.empty')" />
        <ul v-else>
            <NoteCard
                v-for="note in notes"
                :key="note.id"
                :body="note.body"
                :author="note.author?.name ?? null"
                :created-at="note.created_at"
                :website="note.website?.domain"
            >
                <Badge v-if="note.author?.client_id" variant="secondary">{{ t('notes.fromClient') }}</Badge>
                <Badge v-else variant="outline">{{ t(`enums.noteVisibility.${note.visibility}`) }}</Badge>
            </NoteCard>
        </ul>
    </SectionCard>
</template>
