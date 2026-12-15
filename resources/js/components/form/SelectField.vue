<script setup lang="ts">
import type { Option } from '@/types/global';

import FieldWrapper from './FieldWrapper.vue';

defineProps<{
    id: string;
    label?: string;
    error?: string;
    hint?: string;
    required?: boolean;
    options: Option[] | string[];
    placeholder?: string;
    disabled?: boolean;
}>();

const model = defineModel<string | null>({ default: '' });

function value(option: Option | string): string {
    return typeof option === 'string' ? option : option.value;
}
function text(option: Option | string): string {
    return typeof option === 'string' ? option : option.label;
}
</script>

<template>
    <FieldWrapper :id="id" :label="label" :error="error" :hint="hint" :required="required">
        <select
            :id="id"
            v-model="model"
            :name="id"
            :required="required"
            :disabled="disabled"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${id}-error` : undefined"
            class="h-11 w-full rounded-md border border-input bg-card px-3 text-base text-foreground shadow-xs outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 disabled:opacity-60 aria-invalid:border-destructive sm:text-sm"
        >
            <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
            <option v-for="option in options" :key="value(option)" :value="value(option)">{{ text(option) }}</option>
        </select>
    </FieldWrapper>
</template>
