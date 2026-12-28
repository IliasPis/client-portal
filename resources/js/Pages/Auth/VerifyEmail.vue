<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import { Button } from '@/Components/ui/button';

defineProps<{ status: string | null }>();

const { t } = useI18n();
const page = usePage();
const form = useForm({});
</script>

<template>
    <Head :title="t('auth.verify')" />
    <h1 class="text-2xl font-semibold tracking-tight">{{ t('auth.verify') }}</h1>
    <p class="mt-3 text-sm text-muted-foreground">{{ t('auth.verifyText', { email: page.props.auth?.email }) }}</p>
    <p v-if="status === 'verification-link-sent'" role="status" class="mt-3 text-sm">{{ t('auth.verifySent') }}</p>

    <form class="mt-6 grid gap-3" @submit.prevent="form.post(route('verification.send'))">
        <Button type="submit" size="lg" :disabled="form.processing">{{ t('auth.sendAgain') }}</Button>
        <Button as-child variant="outline" size="lg">
            <Link :href="route('profile.edit')">{{ t('auth.correctEmail') }}</Link>
        </Button>
        <Button type="button" variant="ghost" @click="router.post(route('logout'))">{{ t('account.signOut') }}</Button>
    </form>
</template>
