import { router } from '@inertiajs/vue3';
import { shallowRef } from 'vue';
import { useI18n } from 'vue-i18n';

interface Question {
    title: string;
    text: string;
    action: string;
    /** Label of an extra tick box, if the answer needs one. */
    option?: string;
}

interface Answer {
    option: boolean;
}

/** Shown by ConfirmDialog, which sits once in the layout. */
export const question = shallowRef<(Question & { answer: (answer: Answer | null) => void }) | null>(null);

/** Resolves with null when the person changes their mind. */
export function confirm(details: Question): Promise<Answer | null> {
    return new Promise((resolve) => {
        question.value = {
            ...details,
            answer(answer) {
                question.value = null;
                resolve(answer);
            },
        };
    });
}

/**
 * Asks before a record is removed. For records a client can see, the team
 * chooses whether they disappear there as well.
 */
export function useRemoval() {
    const { t } = useI18n();

    return async function remove(url: string, item: string, seenByClient = false) {
        const answer = await confirm({
            title: t('removal.title'),
            text: t('removal.text', { item }),
            action: t('common.delete'),
            option: seenByClient ? t('removal.alsoForClient') : undefined,
        });

        if (answer) {
            router.delete(url, { data: { also_for_client: answer.option }, preserveScroll: true });
        }
    };
}
