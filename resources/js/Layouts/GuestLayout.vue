<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppBrand from '@/Components/shared/AppBrand.vue';
import { languageName } from '@/lib/i18n';

const page = usePage();
</script>

<template>
    <div class="grid min-h-dvh grid-rows-[auto_1fr_auto] bg-rail text-rail-foreground">
        <header class="mx-auto w-full max-w-md px-4 pt-10 sm:pt-16">
            <AppBrand class="text-lg" />
        </header>
        <main class="mx-auto w-full max-w-md px-4 py-8">
            <div class="rounded-2xl bg-card p-6 text-card-foreground shadow-2xl sm:p-8">
                <p v-if="page.props.errors.session" role="alert" class="mb-6 text-sm text-destructive">
                    {{ page.props.errors.session }}
                </p>
                <slot />
            </div>
        </main>
        <footer class="mx-auto flex w-full max-w-md gap-4 px-4 pb-10 text-sm">
            <button
                v-for="locale in page.props.locales"
                :key="locale"
                type="button"
                :lang="locale"
                :aria-current="locale === page.props.locale ? 'true' : undefined"
                class="text-rail-muted hover:text-rail-foreground aria-[current=true]:font-semibold aria-[current=true]:text-rail-foreground"
                @click="router.post(route('locale.update'), { locale }, { preserveState: true })"
            >
                {{ languageName(locale) }}
            </button>
        </footer>
    </div>
</template>
