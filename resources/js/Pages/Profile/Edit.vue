<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import FormField from '@/Components/shared/FormField.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { useAccount } from '@/composables/useAccount';

const props = defineProps<{
    status: string | null;
    emailVerified: boolean;
    /** Empty for the team, which receives every email. */
    emailTopics: Record<string, boolean>;
}>();

const { t } = useI18n();
const { account } = useAccount();

const details = useForm({ name: account.value.name, email: account.value.email });
const password = useForm({ current_password: '', password: '', password_confirmation: '' });

function savePassword() {
    password.put(route('password.update'), { preserveScroll: true, onSuccess: () => password.reset() });
}

function setTopic(topic: string, wanted: boolean) {
    router.patch(route('profile.emailTopics'), { [topic]: wanted }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <PageHeader :title="t('navigation.account')" />

    <div class="grid max-w-2xl gap-6">
        <SectionCard :title="t('profile.details')">
            <form
                class="grid gap-5 p-5"
                @submit.prevent="details.patch(route('profile.update'), { preserveScroll: true })"
            >
                <FormField v-slot="field" :label="t('fields.name')" :error="details.errors.name">
                    <Input v-bind="field" v-model="details.name" autocomplete="name" required />
                </FormField>
                <FormField
                    v-slot="field"
                    :label="t('fields.email')"
                    :hint="t('profile.emailHint')"
                    :error="details.errors.email"
                >
                    <Input v-bind="field" v-model="details.email" type="email" autocomplete="username" required />
                </FormField>
                <p v-if="!emailVerified" role="status" class="text-sm">
                    {{ props.status === 'verification-link-sent' ? t('auth.verifySent') : t('profile.notVerified') }}
                </p>
                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="details.processing">{{ t('common.save') }}</Button>
                    <p role="status" class="text-sm text-muted-foreground">
                        {{ details.recentlySuccessful ? t('common.saved') : '' }}
                    </p>
                </div>
            </form>
        </SectionCard>

        <SectionCard :title="t('profile.password')" :text="t('profile.passwordText')">
            <form class="grid gap-5 p-5" @submit.prevent="savePassword">
                <FormField
                    v-slot="field"
                    :label="t('fields.current_password')"
                    :error="password.errors.current_password"
                >
                    <Input
                        v-bind="field"
                        v-model="password.current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                    />
                </FormField>
                <FormField v-slot="field" :label="t('fields.new_password')" :error="password.errors.password">
                    <Input
                        v-bind="field"
                        v-model="password.password"
                        type="password"
                        autocomplete="new-password"
                        required
                    />
                </FormField>
                <FormField
                    v-slot="field"
                    :label="t('fields.password_confirmation')"
                    :error="password.errors.password_confirmation"
                >
                    <Input
                        v-bind="field"
                        v-model="password.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                    />
                </FormField>
                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="password.processing">{{ t('profile.changePassword') }}</Button>
                    <p role="status" class="text-sm text-muted-foreground">
                        {{ password.recentlySuccessful ? t('common.saved') : '' }}
                    </p>
                </div>
            </form>
        </SectionCard>

        <SectionCard
            v-if="Object.keys(emailTopics).length > 0"
            :title="t('profile.emails')"
            :text="t('profile.emailsText')"
        >
            <div class="grid gap-3 p-5">
                <CheckboxField
                    v-for="(wanted, topic) in emailTopics"
                    :key="topic"
                    :model-value="wanted"
                    :label="t(`profile.topics.${topic}`)"
                    @update:model-value="setTopic(topic, $event)"
                />
            </div>
        </SectionCard>
    </div>
</template>
