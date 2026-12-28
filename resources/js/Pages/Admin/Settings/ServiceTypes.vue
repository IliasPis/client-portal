<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import ListRow from '@/Components/shared/ListRow.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import CategoryFormDialog from '@/Components/staff/CategoryFormDialog.vue';
import RowActions from '@/Components/staff/RowActions.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { useRemoval } from '@/composables/useConfirm';
import type { ServiceType, TicketCategory } from '@/types/staff';

defineProps<{ serviceTypes: (ServiceType & { services_count: number; ticket_categories: TicketCategory[] })[] }>();

const { t } = useI18n();
const remove = useRemoval();
const dialog = ref<{ category: TicketCategory | null; serviceTypeId: number } | null>(null);
</script>

<template>
    <PageHeader :title="t('settings.title')" :text="t('settings.text')" />

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <SectionCard
            v-for="type in serviceTypes"
            :key="type.id"
            :title="type.name"
            :text="`${t(`enums.serviceCategory.${type.category}`)} · ${t('settings.usedBy', type.services_count)}`"
        >
            <template #action>
                <Button
                    variant="outline"
                    size="sm"
                    :aria-label="t('settings.newCategoryFor', { type: type.name })"
                    @click="dialog = { category: null, serviceTypeId: type.id }"
                >
                    <Plus />{{ t('settings.newCategory') }}
                </Button>
            </template>
            <EmptyState v-if="type.ticket_categories.length === 0" :text="t('settings.noCategories')" />
            <ul v-else>
                <ListRow v-for="category in type.ticket_categories" :key="category.id" :title="category.name">
                    <Badge v-if="category.creates_task" variant="outline">{{ t('settings.task') }}</Badge>
                    <Badge v-if="!category.is_active" variant="secondary">{{ t('settings.inactive') }}</Badge>
                    <RowActions
                        editable
                        :item="category.name"
                        @edit="dialog = { category, serviceTypeId: type.id }"
                        @remove="remove(route('admin.ticketCategories.destroy', category.id), category.name)"
                    />
                </ListRow>
            </ul>
        </SectionCard>
    </div>

    <CategoryFormDialog v-if="dialog" v-bind="dialog" @close="dialog = null" />
</template>
