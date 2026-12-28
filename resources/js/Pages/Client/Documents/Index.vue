<script setup lang="ts">
import { Download } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import ListRow from '@/Components/shared/ListRow.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import { Button } from '@/Components/ui/button';
import { useFormat } from '@/composables/useFormat';
import type { ClientDocument } from '@/types/client';

defineProps<{ documents: ClientDocument[] }>();

const { t } = useI18n();
const { date, fileSize } = useFormat();

const about = (document: ClientDocument) =>
    [
        t(`enums.documentType.${document.type}`),
        date(document.created_at),
        document.website,
        fileSize(document.file.size),
    ]
        .filter(Boolean)
        .join(' · ');
</script>

<template>
    <PageHeader :title="t('navigation.documents')" />

    <div class="rounded-xl border bg-card">
        <EmptyState v-if="documents.length === 0" :text="t('documents.empty')" />
        <ul v-else>
            <ListRow
                v-for="document in documents"
                :key="document.id"
                :title="document.description ?? document.file.name"
                :text="about(document)"
            >
                <Button as-child variant="outline" size="sm">
                    <a
                        :href="route('files.download', document.file.id)"
                        :aria-label="t('files.downloadItem', { item: document.description ?? document.file.name })"
                    >
                        <Download />{{ t('files.download') }}
                    </a>
                </Button>
            </ListRow>
        </ul>
    </div>
</template>
