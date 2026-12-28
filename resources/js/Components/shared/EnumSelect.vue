<script setup lang="ts" generic="Name extends EnumName">
import { useI18n } from 'vue-i18n';
import { NativeSelect } from '@/Components/ui/native-select';
import { enums, type EnumName, type EnumValue } from '@/generated/enums';

/** Offers the cases of an enum of the server, with their translated names. */
defineProps<{
    kind: Name;
    /** Text of an empty first option, for filters. */
    all?: string;
}>();

const value = defineModel<EnumValue<Name> | ''>({ required: true });
const { t } = useI18n();
</script>

<template>
    <NativeSelect v-model="value">
        <option v-if="all" value="">{{ all }}</option>
        <option v-for="option in enums[kind]" :key="option" :value="option">{{ t(`enums.${kind}.${option}`) }}</option>
    </NativeSelect>
</template>
