<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/Components/ui/button';

const props = defineProps<{ status: 403 | 404 | 429 | 500 }>();

const { t } = useI18n();
const page = usePage();
const title = computed(() => t(`errors.${props.status}.title`));
</script>

<template>
    <Head :title="title" />
    <p class="text-sm font-semibold text-muted-foreground">{{ status }}</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ title }}</h1>
    <p class="mt-3 text-sm text-muted-foreground">{{ t(`errors.${status}.text`) }}</p>
    <Button as-child size="lg" class="mt-6 w-full">
        <!-- A full page load: after an error the state of the app is not worth keeping. -->
        <a href="/">{{ page.props.auth ? t('errors.toDashboard') : t('auth.signIn') }}</a>
    </Button>
</template>
