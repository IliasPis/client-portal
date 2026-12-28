<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';

defineProps<{ status: string | null }>();

const { t } = useI18n();
const form = useForm({ email: '', password: '', remember: false });
</script>

<template>
    <Head :title="t('auth.signIn')" />
    <h1 class="text-2xl font-semibold tracking-tight">{{ t('auth.signIn') }}</h1>
    <p v-if="status" role="status" class="mt-3 text-sm text-muted-foreground">{{ status }}</p>

    <form
        class="mt-6 grid gap-5"
        @submit.prevent="form.post(route('login'), { onFinish: () => form.reset('password') })"
    >
        <FormField v-slot="field" :label="t('fields.email')" :error="form.errors.email">
            <Input v-bind="field" v-model="form.email" type="email" autocomplete="username" required />
        </FormField>
        <FormField v-slot="field" :label="t('fields.password')" :error="form.errors.password">
            <Input v-bind="field" v-model="form.password" type="password" autocomplete="current-password" required />
        </FormField>
        <CheckboxField v-model="form.remember" :label="t('auth.remember')" />
        <Button type="submit" size="lg" :disabled="form.processing">{{ t('auth.signIn') }}</Button>
    </form>
    <Link :href="route('password.request')" class="mt-5 inline-block text-sm text-primary hover:underline">{{
        t('auth.forgot')
    }}</Link>
</template>
