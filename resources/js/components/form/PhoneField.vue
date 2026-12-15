<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import type { CountryOption } from '@/types/global';

import FieldWrapper from './FieldWrapper.vue';

/**
 * Téléphone avec indicatif international. La valeur émise est la
 * concaténation « +indicatif numéro » ; le serveur la normalise (E.164).
 */
const props = defineProps<{
    id: string;
    label: string;
    error?: string;
    required?: boolean;
    countries: CountryOption[];
    defaultCountry?: string;
}>();

const model = defineModel<string | null>({ default: '' });

const dialCodes = computed(() =>
    [...new Map(props.countries.map((c) => [c.dialCode, c])).values()].sort((a, b) => a.label.localeCompare(b.label)),
);

function split(value: string | null): { dial: string; number: string } {
    const fallback = props.countries.find((c) => c.value === (props.defaultCountry ?? 'BF'))?.dialCode ?? '+226';
    const raw = (value ?? '').trim();
    const match = [...dialCodes.value]
        .map((c) => c.dialCode)
        .sort((a, b) => b.length - a.length)
        .find((code) => raw.replace(/\s/g, '').startsWith(code));
    if (!match) {
        return { dial: fallback, number: raw };
    }

    return { dial: match, number: raw.replace(/\s/g, '').slice(match.length) };
}

const initial = split(model.value);
const dial = ref(initial.dial);
const number = ref(initial.number);

watch([dial, number], () => {
    model.value = number.value.trim() === '' ? '' : `${dial.value} ${number.value.trim()}`;
});
</script>

<template>
    <FieldWrapper :id="id" :label="label" :error="error" :required="required">
        <div class="flex gap-2">
            <select
                :id="`${id}-dial`"
                v-model="dial"
                aria-label="Indicatif pays"
                class="h-11 w-32 shrink-0 rounded-md border border-input bg-card px-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 sm:text-sm"
            >
                <option v-for="country in dialCodes" :key="country.dialCode" :value="country.dialCode">
                    {{ country.dialCode }} {{ country.value }}
                </option>
            </select>
            <input
                :id="id"
                v-model="number"
                :name="id"
                type="tel"
                inputmode="tel"
                autocomplete="tel-national"
                :required="required"
                placeholder="70 12 34 56"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="error ? `${id}-error` : undefined"
                class="h-11 min-w-0 flex-1 rounded-md border border-input bg-card px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 aria-invalid:border-destructive sm:text-sm"
            />
        </div>
    </FieldWrapper>
</template>
