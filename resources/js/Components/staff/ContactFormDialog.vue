<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import CheckboxField from '@/Components/shared/CheckboxField.vue';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FormDialog from '@/Components/shared/FormDialog.vue';
import FormField from '@/Components/shared/FormField.vue';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { enums, type EnumValue } from '@/generated/enums';
import { languageName } from '@/lib/i18n';
import type { ContactRecord } from '@/types/staff';

const props = defineProps<{ contact: ContactRecord | null; clientId: number }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();
const page = usePage();
const { contact } = props;

const rights = Object.fromEntries(enums.contactRight.map((right) => [right, contact?.[right] ?? false])) as Record<
    EnumValue<'contactRight'>,
    boolean
>;

const form = useForm({
    name: contact?.user.name ?? '',
    email: contact?.user.email ?? '',
    contact_title: contact?.contact_title ?? 'owner',
    locale: contact?.user.locale ?? page.props.locale,
    is_primary: contact?.is_primary ?? false,
    ...rights,
});

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    return contact
        ? form.put(route('admin.contacts.update', contact.id), options)
        : form.post(route('admin.contacts.store', props.clientId), options);
}
</script>

<template>
    <FormDialog
        :title="contact ? t('contacts.edit') : t('contacts.new')"
        :text="contact ? undefined : t('contacts.invitationHint')"
        :action="contact ? undefined : t('contacts.invite')"
        :processing="form.processing"
        @submit="submit"
        @close="emit('close')"
    >
        <FormField v-slot="field" :label="t('fields.name')" :error="form.errors.name" required>
            <Input v-bind="field" v-model="form.name" autocomplete="off" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.email')" :error="form.errors.email" required>
            <Input v-bind="field" v-model="form.email" type="email" autocomplete="off" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.contact_title')" :error="form.errors.contact_title">
            <EnumSelect v-bind="field" v-model="form.contact_title" kind="contactTitle" />
        </FormField>
        <FormField v-slot="field" :label="t('fields.locale')" :error="form.errors.locale">
            <NativeSelect v-bind="field" v-model="form.locale">
                <option v-for="locale in page.props.locales" :key="locale" :value="locale">
                    {{ languageName(locale) }}
                </option>
            </NativeSelect>
        </FormField>
        <fieldset class="grid gap-3 sm:col-span-2">
            <legend class="float-left mb-1 text-sm font-medium">{{ t('contacts.rights') }}</legend>
            <CheckboxField
                v-for="right in enums.contactRight"
                :key="right"
                v-model="form[right]"
                :label="t(`enums.contactRight.${right}`)"
            />
        </fieldset>
        <CheckboxField v-model="form.is_primary" class="border-t pt-5 sm:col-span-2" :label="t('contacts.primary')" />
    </FormDialog>
</template>
