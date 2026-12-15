<script setup lang="ts">
import FieldWrapper from './FieldWrapper.vue';

defineProps<{
    id: string;
    label?: string;
    error?: string;
    hint?: string;
    type?: string;
    required?: boolean;
    autocomplete?: string;
    placeholder?: string;
    disabled?: boolean;
    inputmode?: 'text' | 'email' | 'tel' | 'numeric' | 'search';
}>();

const model = defineModel<string | null>({ default: '' });
</script>

<template>
    <FieldWrapper :id="id" :label="label" :error="error" :hint="hint" :required="required">
        <input
            :id="id"
            v-model="model"
            :name="id"
            :type="type ?? 'text'"
            :required="required"
            :autocomplete="autocomplete"
            :placeholder="placeholder"
            :disabled="disabled"
            :inputmode="inputmode"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${id}-error` : hint ? `${id}-hint` : undefined"
            class="h-11 w-full rounded-md border border-input bg-card px-3 text-base text-foreground shadow-xs transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 disabled:cursor-not-allowed disabled:opacity-60 aria-invalid:border-destructive sm:text-sm"
        />
    </FieldWrapper>
</template>
