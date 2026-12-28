<script setup lang="ts">
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { question } from '@/composables/useConfirm';

const { t } = useI18n();
const option = ref(false);

watch(question, () => (option.value = false));
</script>

<template>
    <Dialog :open="question !== null" @update:open="question?.answer(null)">
        <DialogContent v-if="question" role="alertdialog">
            <DialogHeader>
                <DialogTitle>{{ question.title }}</DialogTitle>
                <DialogDescription>{{ question.text }}</DialogDescription>
            </DialogHeader>
            <CheckboxField v-if="question.option" v-model="option" :label="question.option" />
            <DialogFooter>
                <Button variant="outline" @click="question.answer(null)">{{ t('common.cancel') }}</Button>
                <Button variant="destructive" @click="question.answer({ option })">{{ question.action }}</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
