<script setup lang="ts">
import { Download, Plus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import ListPagination from '@/Components/shared/ListPagination.vue';
import ListTable from '@/Components/shared/ListTable.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import DocumentFormDialog from '@/Components/staff/DocumentFormDialog.vue';
import RowActions from '@/Components/staff/RowActions.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { TableCell, TableHead } from '@/Components/ui/table';
import { useRemoval } from '@/composables/useConfirm';
import { useFilters } from '@/composables/useFilters';
import { useFormat } from '@/composables/useFormat';
import type { ClientOption, Paginated, WebsiteOption } from '@/types';
import type { DocumentRecord } from '@/types/staff';

const props = defineProps<{
    documents: Paginated<DocumentRecord & { client: ClientOption; website: { id: number; domain: string } | null }>;
    filters: { client_id?: string };
    clients: ClientOption[];
    websites: WebsiteOption[];
}>();

const { t } = useI18n();
const { date, fileSize } = useFormat();
const remove = useRemoval();

const filters = useFilters('admin.documents.index', props.filters, ['client_id']);
const creating = ref(false);
const nameOf = (document: DocumentRecord) => document.description ?? document.file.original_filename;
</script>

<template>
    <PageHeader :title="t('navigation.documents')">
        <template #actions>
            <Button @click="creating = true"><Plus />{{ t('documents.new') }}</Button>
        </template>
    </PageHeader>

    <NativeSelect v-model="filters.client_id" class="mb-4 max-w-72" :aria-label="t('fields.client')">
        <option value="">{{ t('common.allClients') }}</option>
        <option v-for="client in clients" :key="client.id" :value="String(client.id)">{{ client.company_name }}</option>
    </NativeSelect>

    <ListTable :rows="documents.data" :caption="t('navigation.documents')" :empty="t('documents.empty')">
        <template #head>
            <TableHead>{{ t('fields.file') }}</TableHead>
            <TableHead class="hidden sm:table-cell">{{ t('fields.client') }}</TableHead>
            <TableHead class="hidden md:table-cell">{{ t('fields.type') }}</TableHead>
            <TableHead class="hidden lg:table-cell">{{ t('fields.created_at') }}</TableHead>
            <TableHead
                ><span class="sr-only">{{ t('common.actions') }}</span></TableHead
            >
        </template>

        <template #default="{ row: document }">
            <TableCell>
                <a
                    :href="route('files.download', document.file.id)"
                    class="inline-flex items-center gap-1.5 font-medium hover:underline"
                >
                    <Download class="size-4 shrink-0 text-muted-foreground" />{{ nameOf(document) }}
                </a>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    {{ fileSize(document.file.size_bytes) }}
                    <Badge v-if="document.visible_to_client" variant="outline">{{ t('common.visibleToClient') }}</Badge>
                </p>
            </TableCell>
            <TableCell class="hidden sm:table-cell">
                {{ document.client.company_name }}
                <span v-if="document.website" class="block text-xs text-muted-foreground">{{
                    document.website.domain
                }}</span>
            </TableCell>
            <TableCell class="hidden md:table-cell">{{ t(`enums.documentType.${document.type}`) }}</TableCell>
            <TableCell class="hidden lg:table-cell">
                {{ date(document.created_at) }}
                <span v-if="document.uploaded_by" class="block text-xs text-muted-foreground">{{
                    document.uploaded_by.name
                }}</span>
            </TableCell>
            <TableCell>
                <RowActions
                    :item="nameOf(document)"
                    @remove="
                        remove(
                            route('admin.documents.destroy', document.id),
                            nameOf(document),
                            document.visible_to_client,
                        )
                    "
                />
            </TableCell>
        </template>
    </ListTable>
    <ListPagination :list="documents" />

    <DocumentFormDialog
        v-if="creating"
        :clients="clients"
        :websites="websites"
        :client-id="filters.client_id ? Number(filters.client_id) : null"
        @close="creating = false"
    />
</template>
