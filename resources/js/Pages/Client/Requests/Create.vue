<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import EnumSelect from '@/Components/shared/EnumSelect.vue';
import FileField from '@/Components/shared/FileField.vue';
import FormField from '@/Components/shared/FormField.vue';
import PageHeader from '@/Components/shared/PageHeader.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import type { EnumValue } from '@/generated/enums';
import type { Named } from '@/types';

const props = defineProps<{
    websites: { id: number; domain: string }[];
    services: (Named & { website_id: number | null; service_type_id: number })[];
    /** Categories without a service type are open to everybody. */
    categories: (Named & { service_type_id: number | null })[];
}>();

const { t } = useI18n();

/** The page of a website links here with its number. */
const requested = Number(new URLSearchParams(window.location.search).get('website'));

const form = useForm({
    website_id:
        props.websites.find((website) => website.id === requested)?.id ??
        (props.websites.length === 1 ? props.websites[0].id : null),
    service_id: null as number | null,
    ticket_category_id: null as number | null,
    priority: 'normal' as EnumValue<'priority'>,
    title: '',
    description: '',
    url: '',
    attachments: [] as File[],
});

const services = computed(() =>
    props.services.filter(
        (service) => form.website_id === null || service.website_id === null || service.website_id === form.website_id,
    ),
);

/** A service brings the categories of its plan, for example the updates of a maintenance plan. */
const categories = computed(() => {
    const type = props.services.find((service) => service.id === form.service_id)?.service_type_id;

    return props.categories.filter(
        (category) => category.service_type_id === null || category.service_type_id === type,
    );
});

watch(services, (offered) => {
    if (!offered.some((service) => service.id === form.service_id)) {
        form.service_id = null;
    }
});

watch(categories, (offered) => {
    if (!offered.some((category) => category.id === form.ticket_category_id)) {
        form.ticket_category_id = null;
    }
});
</script>

<template>
    <PageHeader
        :title="t('requests.new')"
        :text="t('requests.newText')"
        :back="{ href: route('client.requests.index'), label: t('navigation.requests') }"
    />

    <form
        class="grid max-w-3xl gap-5 rounded-xl border bg-card p-5 sm:grid-cols-2 sm:p-6"
        @submit.prevent="form.post(route('client.requests.store'))"
    >
        <FormField v-slot="field" :label="t('fields.website')" :error="form.errors.website_id">
            <NativeSelect v-bind="field" v-model="form.website_id">
                <option :value="null">{{ t('requests.noWebsite') }}</option>
                <option v-for="website in websites" :key="website.id" :value="website.id">{{ website.domain }}</option>
            </NativeSelect>
        </FormField>
        <FormField
            v-slot="field"
            :label="t('fields.service')"
            :hint="t('requests.serviceHint')"
            :error="form.errors.service_id"
        >
            <NativeSelect v-bind="field" v-model="form.service_id">
                <option :value="null">{{ t('requests.noService') }}</option>
                <option v-for="service in services" :key="service.id" :value="service.id">{{ service.name }}</option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.category')" :error="form.errors.ticket_category_id" required>
            <NativeSelect v-bind="field" v-model="form.ticket_category_id">
                <option v-for="category in categories" :key="category.id" :value="category.id">
                    {{ category.name }}
                </option>
            </NativeSelect>
        </FormField>
        <FormField v-slot="field" :label="t('fields.priority')" :error="form.errors.priority">
            <EnumSelect v-bind="field" v-model="form.priority" kind="priority" />
        </FormField>
        <FormField v-slot="field" class="sm:col-span-2" :label="t('fields.title')" :error="form.errors.title" required>
            <Input v-bind="field" v-model="form.title" />
        </FormField>
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.description')"
            :hint="t('requests.descriptionHint')"
            :error="form.errors.description"
            required
        >
            <Textarea v-bind="field" v-model="form.description" rows="6" />
        </FormField>
        <FormField
            v-slot="field"
            class="sm:col-span-2"
            :label="t('fields.url')"
            :hint="t('requests.urlHint')"
            :error="form.errors.url"
        >
            <Input v-bind="field" v-model="form.url" type="url" placeholder="https://" />
        </FormField>
        <FileField
            v-model="form.attachments"
            class="sm:col-span-2"
            name="attachments"
            :label="t('files.attachments')"
            :errors="form.errors"
            multiple
        />
        <div class="flex justify-end sm:col-span-2">
            <Button type="submit" size="lg" :disabled="form.processing">{{ t('requests.submit') }}</Button>
        </div>
    </form>
</template>
