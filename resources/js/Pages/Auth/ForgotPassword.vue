<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import FormField from '@/Components/shared/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';

defineProps<{ status: string | null }>();

const { t } = useI18n();
const form = useForm({ email: '' });
</script>

<template>
    <Head :title="t('auth.forgot')" />
    <h1 class="text-2xl font-semibold tracking-tight">{{ t('auth.forgot') }}</h1>
    <p v-if="status" role="status" class="mt-3 text-sm">{{ status }}</p>
    <template v-else>
        <p class="mt-3 text-sm text-muted-foreground">{{ t('auth.forgotText') }}</p>
        <form class="mt-6 grid gap-5" @submit.prevent="form.post(route('password.email'))">
            <FormField v-slot="field" :label="t('fields.email')" :error="form.errors.email">
                <Input v-bind="field" v-model="form.email" type="email" autocomplete="username" required />
            </FormField>
            <Button type="submit" size="lg" :disabled="form.processing">{{ t('auth.sendLink') }}</Button>
        </form>
    </template>
    <Link :href="route('login')" class="mt-5 inline-block text-sm text-primary hover:underline">{{
        t('auth.backToSignIn')
    }}</Link>
</template>
