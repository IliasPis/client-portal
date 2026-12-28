<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import FormField from '@/Components/shared/FormField.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import ReminderText from '@/Components/shared/ReminderText.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import ViewTabs from '@/Components/shared/ViewTabs.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import type { ClientReminder } from '@/types/client';

defineProps<{ reminders: ClientReminder[]; view: string }>();

const { t } = useI18n();
const form = useForm({ title: '', description: '', remind_at: '' });

function submit() {
    form.post(route('client.reminders.store'), { preserveScroll: true, onSuccess: () => form.reset() });
}

function setDone(reminder: ClientReminder, done: boolean) {
    router.put(
        route('client.reminders.update', reminder.id),
        { status: done ? 'completed' : 'upcoming' },
        { preserveScroll: true },
    );
}
</script>

<template>
    <PageHeader :title="t('navigation.reminders')" :text="t('reminders.clientText')" />

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0">
            <ViewTabs
                list="reminders"
                route-name="client.reminders.index"
                :views="['upcoming', 'completed', 'all']"
                :current="view"
            />
            <div class="rounded-xl border bg-card">
                <EmptyState v-if="reminders.length === 0" :text="t('reminders.empty')" />
                <ul v-else>
                    <li
                        v-for="reminder in reminders"
                        :key="reminder.id"
                        class="flex items-start gap-3 border-b px-5 py-3.5 text-sm last:border-b-0"
                    >
                        <Checkbox
                            class="mt-0.5"
                            :model-value="reminder.status === 'completed'"
                            :aria-label="t('reminders.done', { title: reminder.title })"
                            @update:model-value="setDone(reminder, $event === true)"
                        />
                        <ReminderText :reminder="reminder" />
                    </li>
                </ul>
            </div>
        </div>
        <SectionCard :title="t('reminders.new')">
            <form class="grid gap-4 p-5" @submit.prevent="submit">
                <FormField v-slot="field" :label="t('fields.title')" :error="form.errors.title" required>
                    <Input v-bind="field" v-model="form.title" />
                </FormField>
                <FormField v-slot="field" :label="t('fields.remind_at')" :error="form.errors.remind_at" required>
                    <Input v-bind="field" v-model="form.remind_at" type="date" />
                </FormField>
                <FormField v-slot="field" :label="t('fields.description')" :error="form.errors.description">
                    <Textarea v-bind="field" v-model="form.description" rows="2" />
                </FormField>
                <Button type="submit" :disabled="form.processing">{{ t('common.save') }}</Button>
            </form>
        </SectionCard>
    </div>
</template>
