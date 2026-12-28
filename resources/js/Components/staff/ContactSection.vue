<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { MailPlus, Pencil, UserCheck, UserPlus, UserX } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EmptyState from '@/Components/shared/EmptyState.vue';
import SectionCard from '@/Components/shared/SectionCard.vue';
import ContactFormDialog from '@/Components/staff/ContactFormDialog.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { useFormat } from '@/composables/useFormat';
import { enums } from '@/generated/enums';
import type { ContactRecord } from '@/types/staff';

/** The people of a client who can sign in, and what each of them may see. */
defineProps<{ clientId: number; contacts: ContactRecord[]; editable: boolean }>();

const { t } = useI18n();
const { dateTime } = useFormat();

const dialog = ref<{ contact: ContactRecord | null } | null>(null);
const invited = ref<number | null>(null);

function setAccess(contact: ContactRecord, active: boolean) {
    router.patch(route('admin.contacts.access', contact.id), { is_active: active }, { preserveScroll: true });
}

function invite(contact: ContactRecord) {
    router.post(
        route('admin.contacts.invite', contact.id),
        {},
        { preserveScroll: true, onSuccess: () => (invited.value = contact.id) },
    );
}
</script>

<template>
    <SectionCard :title="t('contacts.title')" :text="t('contacts.text')">
        <template v-if="editable" #action>
            <Button size="sm" @click="dialog = { contact: null }"><UserPlus />{{ t('contacts.new') }}</Button>
        </template>

        <EmptyState v-if="contacts.length === 0" :text="t('contacts.empty')" />
        <ul v-else>
            <li
                v-for="contact in contacts"
                :key="contact.id"
                class="grid gap-3 border-b px-5 py-4 text-sm last:border-b-0"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2 font-medium">
                            {{ contact.user.name }}
                            <Badge v-if="contact.is_primary" variant="secondary">{{ t('contacts.primary') }}</Badge>
                            <Badge v-if="!contact.user.is_active" variant="destructive">{{
                                t('contacts.accessOff')
                            }}</Badge>
                        </p>
                        <p class="mt-0.5 break-all text-muted-foreground">
                            {{ t(`enums.contactTitle.${contact.contact_title}`) }} · {{ contact.user.email }}
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{
                                contact.user.last_login_at
                                    ? t('contacts.lastLogin', { time: dateTime(contact.user.last_login_at) })
                                    : t('contacts.neverSignedIn')
                            }}
                        </p>
                    </div>
                    <div v-if="editable" class="flex flex-wrap gap-1.5">
                        <Button
                            variant="outline"
                            size="sm"
                            :aria-label="t('common.editItem', { item: contact.user.name })"
                            @click="dialog = { contact }"
                        >
                            <Pencil />{{ t('common.edit') }}
                        </Button>
                        <Button
                            v-if="!contact.user.last_login_at && contact.user.is_active"
                            variant="outline"
                            size="sm"
                            :disabled="invited === contact.id"
                            @click="invite(contact)"
                        >
                            <MailPlus />{{
                                invited === contact.id ? t('contacts.invitationSent') : t('contacts.inviteAgain')
                            }}
                        </Button>
                        <Button
                            v-if="contact.user.is_active"
                            variant="outline"
                            size="sm"
                            @click="setAccess(contact, false)"
                        >
                            <UserX />{{ t('contacts.switchOff') }}
                        </Button>
                        <Button v-else variant="outline" size="sm" @click="setAccess(contact, true)">
                            <UserCheck />{{ t('contacts.switchOn') }}
                        </Button>
                    </div>
                </div>
                <ul class="flex flex-wrap gap-1.5" :aria-label="t('contacts.rights')">
                    <li v-for="right in enums.contactRight.filter((right) => contact[right])" :key="right">
                        <Badge variant="outline">{{ t(`enums.contactRight.${right}`) }}</Badge>
                    </li>
                </ul>
            </li>
        </ul>

        <ContactFormDialog v-if="dialog" :contact="dialog.contact" :client-id="clientId" @close="dialog = null" />
    </SectionCard>
</template>
