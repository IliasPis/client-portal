<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';

/**
 * Frame of every form in a dialog. It is open for as long as it exists: the
 * page renders it with v-if, so each opening starts with a fresh form.
 */
defineProps<{ title: string; text?: string; action?: string; processing: boolean; wide?: boolean }>();
defineEmits<{ submit: []; close: [] }>();

const { t } = useI18n();
</script>

<template>
    <Dialog :open="true" @update:open="$emit('close')">
        <DialogContent :class="wide ? 'sm:max-w-3xl' : 'sm:max-w-xl'">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription :class="{ 'sr-only': !text }">{{
                    text ?? t('common.requiredFields')
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid gap-5 sm:grid-cols-2" @submit.prevent="$emit('submit')">
                <slot />
                <DialogFooter class="sm:col-span-2">
                    <Button type="button" variant="outline" @click="$emit('close')">{{ t('common.cancel') }}</Button>
                    <Button type="submit" :disabled="processing">{{ action ?? t('common.save') }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
