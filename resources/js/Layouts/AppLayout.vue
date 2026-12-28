<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { nextTick, useTemplateRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/Components/shared/ConfirmDialog.vue';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import StaffLayout from '@/Layouts/StaffLayout.vue';

/** Frame of every page behind the sign-in, for both sides. */
const page = usePage();
const { t } = useI18n();
const content = useTemplateRef('content');

// The browser does not notice that a new page was opened. Moving the focus
// lets a screen reader read it, and Tab continue, from the top.
watch(
    () => page.component,
    () => nextTick(() => content.value?.focus({ preventScroll: true })),
);
</script>

<template>
    <a
        href="#content"
        class="fixed top-2 left-2 z-50 -translate-y-16 rounded-md bg-primary px-4 py-2 text-primary-foreground focus:translate-y-0"
    >
        {{ t('navigation.skip') }}
    </a>

    <component :is="page.props.auth?.side === 'staff' ? StaffLayout : ClientLayout" v-if="page.props.auth">
        <div id="content" ref="content" tabindex="-1" class="outline-none">
            <p
                v-if="page.props.errors.session"
                role="alert"
                class="mb-6 rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive"
            >
                {{ page.props.errors.session }}
            </p>
            <slot />
        </div>
    </component>

    <ConfirmDialog />
</template>
