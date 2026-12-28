<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import FormField from '@/Components/shared/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';

/** Reached through a link in an email: a first password after an invitation, or a new one. */
const props = defineProps<{ email: string | null; token: string; invited: boolean }>();

const { t } = useI18n();
const form = useForm({ token: props.token, email: props.email ?? '', password: '', password_confirmation: '' });

function submit() {
    form.post(route(props.invited ? 'invitation.accept' : 'password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="invited ? t('auth.welcome') : t('auth.newPassword')" />
    <h1 class="text-2xl font-semibold tracking-tight">{{ invited ? t('auth.welcome') : t('auth.newPassword') }}</h1>
    <p class="mt-3 text-sm text-muted-foreground">{{ invited ? t('auth.welcomeText') : t('auth.newPasswordText') }}</p>

    <form class="mt-6 grid gap-5" @submit.prevent="submit">
        <FormField v-slot="field" :label="t('fields.email')" :error="form.errors.email">
            <Input v-bind="field" v-model="form.email" type="email" autocomplete="username" readonly />
        </FormField>
        <FormField v-slot="field" :label="t('fields.new_password')" :error="form.errors.password">
            <Input v-bind="field" v-model="form.password" type="password" autocomplete="new-password" required />
        </FormField>
        <FormField v-slot="field" :label="t('fields.password_confirmation')" :error="form.errors.password_confirmation">
            <Input
                v-bind="field"
                v-model="form.password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            />
        </FormField>
        <Button type="submit" size="lg" :disabled="form.processing">{{ t('auth.savePassword') }}</Button>
    </form>
</template>
